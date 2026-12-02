<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Illuminate\Contracts\View\View;
use Illuminate\Support\MessageBag;
use Livewire\Attributes\Locked;
use Livewire\Component;
use LogicException;
use Trama\Data\SortDirection;
use Trama\Instantiator;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldRenderer;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\TableRenderer;

/**
 * Shows one story of the gallery, and holds what its components keep on the
 * server: the values of its fields and the sorting of its tables.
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

    private GalleryIndex $index;

    private Instantiator $instantiator;

    private FieldRenderer $fields;

    private TableRenderer $tables;

    private StoryCode $code;

    private CodeHighlighter $highlighter;

    public function boot(
        GalleryIndex $index,
        Instantiator $instantiator,
        FieldRenderer $fields,
        TableRenderer $tables,
        StoryCode $code,
        CodeHighlighter $highlighter,
    ): void {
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
     * column turns the direction.
     */
    public function sortBy(string $column): void
    {
        $this->sortedDescending = $this->sortedBy === $column && ! $this->sortedDescending;
        $this->sortedBy = $column;
    }

    public function render(): View
    {
        $story = $this->resolveStory();

        foreach ($story->errors() as $field => $message) {
            $this->addError("formData.{$field}", $message);
        }

        $cases = [];
        $hasTable = false;

        foreach ($story->cases() as $case) {
            $built = ($case->build)();
            $hasTable = $hasTable || is_array($built);

            $cases[] = new StoryCaseViewData(
                name: $case->name,
                component: $built instanceof Field
                    ? $this->drawField($built)
                    : $this->tables->render(
                        columns: $built,
                        rows: $this->sorted($case->rows),
                        sortedBy: $this->sortedBy,
                        sortDirection: $this->sortedDescending ? SortDirection::Descending : SortDirection::Ascending,
                        sortMethod: 'sortBy',
                        emptyState: $case->emptyState ?? new EmptyStateViewData('No records found.', null),
                    ),
                code: $this->highlighter->highlight($this->code->of($case->build)),
            );
        }

        /** @var view-string $view */
        $view = 'trama::gallery.story';

        return view($view, [
            'data' => new StoryViewData(
                title: $story->title(),
                description: $story->description(),
                cases: $cases,
                wide: $hasTable,
                serverState: $this->serverState($hasTable),
            ),
        ]);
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

    private function serverState(bool $hasTable): ?string
    {
        $state = $hasTable
            ? ['sortedBy' => $this->sortedBy, 'direction' => $this->sortedDescending ? 'descending' : 'ascending']
            : $this->formData;

        return $state === [] ? null : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
