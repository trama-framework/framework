<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;
use Illuminate\Support\MessageBag;
use Livewire\Attributes\Locked;
use Livewire\Component;
use LogicException;
use Trama\Data\Api\ApiException;
use Trama\Data\Criteria;
use Trama\Data\CursorPagination;
use Trama\Data\Model;
use Trama\Data\Pagination;
use Trama\Data\SortDirection;
use Trama\Data\Source;
use Trama\Instantiator;
use Trama\Screen\Block\Block;
use Trama\Screen\Block\BlockFailure;
use Trama\Screen\Block\DisplayBlock;
use Trama\Screen\Block\GridBlock;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\Block\RecordReference;
use Trama\Screen\Block\SectionBlock;
use Trama\Screen\Block\TableBlock;
use Trama\Screen\Display\DisplayContent;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Display\Value;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Form\SelectField;
use Trama\Screen\Form\SourceOptions;
use Trama\Screen\Form\TextField;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Page\ContainerViewData;
use Trama\Screen\Page\GridViewData;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Page\PieceRenderer;
use Trama\Screen\Page\SectionViewData;
use Trama\Screen\Piece\ContainerPiece;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Table\Column;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\PageSizesViewData;
use Trama\Screen\Table\ServerCall;
use Trama\Screen\Table\TableAddress;
use Trama\Screen\Table\TableFilters;
use Trama\Screen\Table\TableRenderer;

/**
 * Shows one story of the gallery, and holds what its components keep on the
 * server: the values of its fields, and the sorting and the page of its tables.
 *
 * Internal. It stands where a form block and a table block will be, and the
 * components it draws are the real ones.
 *
 * @internal
 */
final class GalleryStory extends Component
{
    /** The story to show, as it is named in the address. */
    #[Locked]
    public string $story = '';

    /** @var array<string, mixed> */
    public array $formData = [];

    public ?string $sortedBy = null;

    public bool $sortedDescending = false;

    /** The page of the tables of the story that are in numbered pages. */
    public int $page = 1;

    /** The size of a page the person chose, of the tables of the story that let them choose; null for the size of each. */
    public ?int $size = null;

    /** The cursor of the tables of the story that are paginated by cursor. */
    public ?string $cursor = null;

    /**
     * The filters of the tables of the story that have them, once they were
     * applied or cleared: by the position of the case, the value of each.
     *
     * @var array<int, array<string, string>>
     */
    public array $filters = [];

    private TableAddress $address;

    /** @var array<string, Model> the record of each reference of the story, read once */
    private array $references = [];

    private TableFilters $tableFilters;

    private SourceOptions $sourceOptions;

    private DisplayRenderer $displays;

    private Request $request;

    private GalleryIndex $index;

    private Instantiator $instantiator;

    private FieldRenderer $fields;

    private TableRenderer $tables;

    private StoryCode $code;

    private BlockFailure $failures;

    private PageLayout $layout;

    /** The code of a request a failed block shows in the gallery. */
    private const string CODE = '4bf92f3577b34da6a3ce929d0e0e4736';

    private CodeHighlighter $highlighter;

    private DisplayContent $displayContent;

    private IconRenderer $icons;

    private PieceRenderer $pieces;

    public function boot(
        GalleryIndex $index,
        Instantiator $instantiator,
        FieldRenderer $fields,
        TableRenderer $tables,
        StoryCode $code,
        CodeHighlighter $highlighter,
        TableAddress $address,
        TableFilters $tableFilters,
        SourceOptions $sourceOptions,
        Request $request,
        DisplayRenderer $displays,
        BlockFailure $failures,
        PageLayout $layout,
        DisplayContent $displayContent,
        IconRenderer $icons,
        PieceRenderer $pieces,
    ): void {
        $this->pieces = $pieces;
        $this->displayContent = $displayContent;
        $this->icons = $icons;
        $this->failures = $failures;
        $this->layout = $layout;
        $this->displays = $displays;
        $this->sourceOptions = $sourceOptions;
        $this->request = $request;
        $this->address = $address;
        $this->tableFilters = $tableFilters;
        $this->index = $index;
        $this->instantiator = $instantiator;
        $this->fields = $fields;
        $this->tables = $tables;
        $this->code = $code;
        $this->highlighter = $highlighter;
    }

    public function mount(string $story): void
    {
        $this->story = $story;
        $this->formData = $this->resolveStory()->values();
    }

    /**
     * Sorts the tables of the story by a column. A second click on the same
     * column turns the direction, and a third takes the sort away.
     */
    public function sortBy(string $column): void
    {
        [$this->sortedBy, $this->sortedDescending] = match (true) {
            $this->sortedBy !== $column => [$column, false],
            ! $this->sortedDescending => [$column, true],
            default => [null, false],
        };
    }

    /** Shows a numbered page of the tables of the story. What is not a page number changes nothing. */
    public function goToPage(mixed $page): void
    {
        $this->page = $this->address->page($page) ?? $this->page;
    }

    /** Shows the page a cursor points to. What is not a cursor changes nothing. */
    public function goToCursor(mixed $cursor): void
    {
        $this->cursor = $this->address->cursor($cursor) ?? $this->cursor;
    }

    /** Shows pages of another size, from the first page. What is not a size of a table of the story changes nothing. */
    public function changeSize(mixed $size): void
    {
        $sizes = array_merge(...array_map(static fn (StoryCase $case): array => $case->sizes, $this->resolveStory()->cases()));
        $size = $this->address->size($size, $sizes);

        if ($size !== null) {
            $this->size = $size;
            $this->page = 1;
            $this->cursor = null;
        }
    }

    /** Applies the filters of one table of the story, with the value the person gave each. */
    public function applyFilters(mixed $case, mixed $values): void
    {
        $position = $this->address->page($case);
        $filters = $position === null ? null : $this->filtersOf($position - 1);

        if ($position !== null && $filters !== null) {
            $this->filters[$position - 1] = $this->tableFilters->fromThePerson($filters, $values);
            $this->dispatch(TableFilters::EVENT, key: $this->filtersKey($position - 1), values: $this->filters[$position - 1]);
        }
    }

    /** Puts the filters of one table of the story at the blank. */
    public function clearFilters(mixed $case): void
    {
        $position = $this->address->page($case);
        $filters = $position === null ? null : $this->filtersOf($position - 1);

        if ($position !== null && $filters !== null) {
            $this->filters[$position - 1] = $this->tableFilters->blank($filters);
            $this->dispatch(TableFilters::EVENT, key: $this->filtersKey($position - 1), values: $this->filters[$position - 1]);
        }
    }

    public function render(): View
    {
        $story = $this->resolveStory();

        foreach ($story->errors() as $field => $message) {
            $this->addError("formData.{$field}", $message);
        }

        $cases = [];
        $hasTable = false;

        $hasDisplay = false;

        foreach ($story->cases() as $position => $case) {
            // A skeleton is drawn as a page draws it: the function of a display is called with no record.
            $built = $case->skeleton ? ($case->build)(null) : ($case->build)();
            // A display answers values and pieces, laid out, when it wants, in grids, sections, rows and stacks.
            $isDisplay = is_array($built) && $built !== [] && ($built[0] instanceof Value || $built[0] instanceof GridBlock || $built[0] instanceof SectionBlock || $built[0] instanceof Piece);
            // A display, a layout, a failure and a skeleton keep nothing on the server.
            $keepsNothing = $isDisplay || $built instanceof Block || $built instanceof ApiException || $built instanceof EmptyState || $case->skeleton;
            $hasDisplay = $hasDisplay || $keepsNothing;
            $hasTable = $hasTable || (is_array($built) && ! $keepsNothing);

            if ($built instanceof Field) {
                $component = $this->drawField($built);
            } elseif ($built instanceof Block) {
                $component = $this->drawLayout($built);
            } elseif ($built instanceof EmptyState) {
                /** @var view-string $view */
                $view = 'trama::block.empty';
                $component = view($view, ['data' => new EmptyStateViewData(
                    title: $built->title,
                    description: $built->description,
                    icon: $built->icon === null ? null : $this->icons->render($built->icon, IconSize::Large),
                )]);
            } elseif ($built instanceof ApiException) {
                // The code of a request, as a block shows it: always the same here, so the picture of the story stays the same.
                $component = $this->failures->render($built, self::CODE);
            } elseif ($isDisplay && $case->skeleton) {
                $component = $this->displays->skeleton($this->displayContent->of($built, self::class), $this->loading());
            } elseif ($isDisplay) {
                $component = $this->displays->render($this->displayContent->of($built, self::class));
            } elseif ($case->skeleton) {
                /** @var list<Column<object>> $built */
                $component = $this->tables->skeleton($built, $case->pageSize ?? 10, [], $case->pageSize !== null, $this->loading());
            } else {
                $filters = $case->filters === null ? [] : ($case->filters)();

                // A select whose options come from a source reads them, as a field of the gallery does.
                foreach ($filters as $filter) {
                    if ($filter instanceof SelectField && ($from = $filter->optionsSource()) !== null) {
                        /** @var Source<Model> $source */
                        $source = $this->instantiator->makeKnowing($from->sourceClass, null);

                        $this->sourceOptions->read($filter, $source, 'gallery', $this->request);
                    }
                }
                // A case opens as its address would say, and then keeps what was applied or cleared.
                // What is kept came from the browser once more: it goes through the fields again.
                $values = isset($this->filters[$position])
                    ? $this->tableFilters->kept($filters, $this->filters[$position])
                    : $this->tableFilters->fromTheAddress($filters, $case->filterValues);
                $clear = new ServerCall('clearFilters', (string) ($position + 1));

                [$rows, $pagination] = $this->pageOf($this->sorted($this->filtered($case->rows, $this->tableFilters->used($values))), $case);

                /** @var list<Column<object>> $built */
                $component = $this->tables->render(
                    columns: $built,
                    rows: $rows,
                    sortedBy: $this->sortedBy,
                    sortDirection: $this->sortedDescending ? SortDirection::Descending : SortDirection::Ascending,
                    sortMethod: 'sortBy',
                    emptyState: match (true) {
                        $rows === [] && $this->tableFilters->used($values) !== [] => $this->tableFilters->noResults($clear),
                        default => $case->emptyState ?? new EmptyStateViewData('No records found.', null),
                    },
                    pagination: $pagination,
                    sizes: $case->sizes === [] ? null : new PageSizesViewData($case->sizes, $this->sizeOf($case) ?? $case->sizes[0], 'changeSize', 'case-'.$position.'-size'),
                    filters: $this->tableFilters->viewData($filters, $values, $this->filtersKey($position), 'applyFilters', [(string) ($position + 1)], $clear, labelsInside: $case->labelsInside),
                );
            }

            $cases[] = new StoryCaseViewData(
                name: $case->name,
                component: $component,
                code: $this->highlighter->highlight($this->code->of($case->filters ?? $case->build)),
            );
        }

        /** @var view-string $view */
        $view = 'trama::gallery.story';

        return view($view, [
            'data' => new StoryViewData(
                title: $story->title(),
                description: $story->description(),
                cases: $cases,
                wide: $hasTable || $hasDisplay,
                // A display keeps nothing on the server.
                serverState: $hasDisplay ? null : $this->serverState($hasTable),
            ),
        ]);
    }

    /**
     * Organisers as a page draws them, with the same view: the displays
     * inside are drawn here, their function called with no record.
     */
    private function drawLayout(Block $layout): View
    {
        // Refused here as on a page: widths that do not match, a section with nothing in it.
        $this->layout->leaves([$layout], self::class);

        /** @var view-string $view */
        $view = 'trama::page.blocks';

        return view($view, ['blocks' => [$this->placed($layout)]]);
    }

    private function placed(mixed $block): GridViewData|SectionViewData|ContainerViewData|Htmlable
    {
        return match (true) {
            $block instanceof GridBlock => $this->layout->drawnGrid($block, array_map($this->placed(...), $block->items)),
            $block instanceof ContainerPiece => new ContainerViewData($block->classes(), array_map($this->placed(...), $block->items)),
            $block instanceof SectionBlock => new SectionViewData($block->title, array_map($this->placed(...), $block->blocks), $block->isFlush, StyleClasses::verticalAlignment($block->verticalAlignment)),
            $block instanceof Piece, $block instanceof PieceBlock => $this->pieces->render($block),
            $block instanceof TableBlock => new HtmlString($this->drawnTable($block)->render()),
            // A display of a reference shows its record, read once for every display of it in the case.
            $block instanceof DisplayBlock => new HtmlString($this->displays->render($this->displayContent->of(($block->values)(new DisplayFactory, $block->reference === null ? null : $this->recordOf($block->reference)), self::class), alignment: $block->verticalAlignment)->render()),
            default => throw new LogicException('A layout of the gallery holds tables, displays, grids, stacks and sections: the gallery draws them itself.'),
        };
    }

    /**
     * The record of a reference, from a source of the gallery, which asks no
     * API: read once for every display of the reference in the story.
     */
    private function recordOf(RecordReference $reference): Model
    {
        $key = $reference->key();

        if (! isset($this->references[$key])) {
            $source = app($reference->sourceClass);

            if (! $source instanceof Source) {
                throw new LogicException("A reference of the gallery names [{$reference->sourceClass}], which is not a source.");
            }

            $this->references[$key] = $source->find($reference->id, new Criteria);
        }

        return $this->references[$key];
    }

    /**
     * A table of a layout of the gallery: the first page its source answers.
     * Its source asks no API: the gallery has none.
     */
    private function drawnTable(TableBlock $block): View
    {
        $table = $this->instantiator->make($block->tableClass);

        /** @var Source<Model> $source */
        $source = $this->instantiator->makeKnowing($table->source(), null);
        $records = $source->list(new Criteria(pageSize: 5));

        return $this->tables->render(
            columns: $table->columns(new ColumnFactory),
            rows: $records->items,
            sortedBy: null,
            sortDirection: SortDirection::Ascending,
            sortMethod: null,
            emptyState: new EmptyStateViewData('No records found.', null),
            verticalAlignment: StyleClasses::verticalAlignment($block->verticalAlignment),
            title: $block->title,
        );
    }

    private function loading(): string
    {
        $text = __('trama::layout.block.loading');

        return is_string($text) ? $text : 'Loading';
    }

    private function resolveStory(): Story
    {
        $class = $this->index->find($this->story);

        if ($class === null) {
            throw new LogicException("The gallery has no story named [{$this->story}].");
        }

        return $this->instantiator->make($class);
    }

    /**
     * @param  Field<object>  $field
     */
    private function drawField(Field $field): View
    {
        // A select whose options come from a source reads them: the gallery has no API, and its sources answer by themselves.
        if ($field instanceof SelectField && ($from = $field->optionsSource()) !== null) {
            /** @var Source<Model> $source */
            $source = $this->instantiator->makeKnowing($from->sourceClass, null);

            $this->sourceOptions->read($field, $source, 'gallery', $this->request);
        }

        $path = "formData.{$field->name}";
        $errorBag = $this->getErrorBag();

        return $this->fields->render(
            field: $field,
            value: $this->formData[$field->name] ?? null,
            errors: $errorBag instanceof MessageBag
                ? array_values(array_filter($errorBag->get($path), is_string(...)))
                : [],
            path: $path,
        );
    }

    /**
     * The filters of the case at a position of the story, or null when that
     * case is not a table with filters.
     *
     * @return ?list<TextField|SelectField>
     */
    private function filtersOf(int $position): ?array
    {
        $case = $this->resolveStory()->cases()[$position] ?? null;

        return $case?->filters === null ? null : ($case->filters)();
    }

    /** What tells the row of filters of one case from the ones of the others. */
    private function filtersKey(int $position): string
    {
        return "case-{$position}-";
    }

    /**
     * The gallery filters its own rows, standing where an API would: a text
     * is found anywhere in the value, whatever its case, and an option is the
     * value itself.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, string>  $filters  each filter that is not blank
     * @return list<array<string, mixed>>
     */
    private function filtered(array $rows, array $filters): array
    {
        return array_values(array_filter($rows, static function (array $row) use ($filters): bool {
            foreach ($filters as $name => $wanted) {
                $value = data_get($row, $name);

                $matches = is_bool($value)
                    ? ($value ? 'true' : 'false') === $wanted
                    : is_scalar($value) && (mb_stripos((string) $value, $wanted) !== false);

                if (! $matches) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * The gallery sorts its own rows, standing where an API would.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function sorted(array $rows): array
    {
        if ($this->sortedBy === null) {
            return $rows;
        }

        usort($rows, fn (array $a, array $b): int => data_get($a, $this->sortedBy) <=> data_get($b, $this->sortedBy));

        return $this->sortedDescending ? array_reverse($rows) : $rows;
    }

    /**
     * The gallery cuts its own rows in pages, standing where an API would,
     * and answers what an API answers: numbered pages with a total, or the
     * cursors of the next and the previous pages. Here a cursor is the
     * position of the first row of a page.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{list<array<string, mixed>>, Pagination|CursorPagination|null}
     */
    private function pageOf(array $rows, StoryCase $case): array
    {
        if ($case->pageSize === null || $case->pageSize < 1) {
            return [$rows, null];
        }

        $size = $this->sizeOf($case) ?? $case->pageSize;
        $total = count($rows);

        // With no controls the first page is shown, and nothing of a page is drawn.
        if (! $case->controls) {
            return [array_slice($rows, 0, $size), null];
        }

        if ($case->byCursor) {
            $start = min(max(0, (int) $this->cursor), max(0, $total - 1));

            return [array_slice($rows, $start, $size), new CursorPagination(
                next: $start + $size < $total ? (string) ($start + $size) : null,
                previous: $start > 0 ? (string) max(0, $start - $size) : null,
                pageSize: $size,
            )];
        }

        $last = max(1, (int) ceil($total / $size));
        $page = min($this->page, $last);

        return [array_slice($rows, ($page - 1) * $size, $size), new Pagination($total, $page, $size, $last)];
    }

    /** The size of a page the person chose for a case, when it is one of its sizes. */
    private function sizeOf(StoryCase $case): ?int
    {
        return $this->size !== null && in_array($this->size, $case->sizes, true) ? $this->size : ($case->sizes === [] ? null : $case->pageSize);
    }

    private function serverState(bool $hasTable): ?string
    {
        $state = $hasTable
            ? ['sortedBy' => $this->sortedBy, 'direction' => $this->sortedDescending ? 'descending' : 'ascending', 'page' => $this->page, 'cursor' => $this->cursor, ...($this->size === null ? [] : ['size' => $this->size]), ...($this->filters === [] ? [] : ['filters' => $this->filters])]
            : $this->formData;

        return $state === [] ? null : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
