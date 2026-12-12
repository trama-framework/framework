<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Locked;
use LogicException;
use Trama\Data\Api\ApiConfigs;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\ForbiddenException;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Pagination;
use Trama\Data\Session;
use Trama\Data\SortDirection;
use Trama\Data\Source;
use Trama\Screen\Form\SelectField;
use Trama\Screen\Form\SourceOptions;
use Trama\Screen\Form\TextField;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Page\Page;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Part\TitleViewData;
use Trama\Screen\Table\Column;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\PageSizesViewData;
use Trama\Screen\Table\ServerCall;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableAddress;
use Trama\Screen\Table\TableConfig;
use Trama\Screen\Table\TableConfigs;
use Trama\Screen\Table\TableFilters;
use Trama\Screen\Table\TableRenderer;

/**
 * The block that shows a table: it asks the source of the table for a page of
 * records and draws them.
 *
 * Its state is what it asked for: the class of the table, the page or the
 * cursor, the column it is sorted by and the direction, with the panel and
 * the page every block keeps. The records are read again each time it is
 * drawn, and never kept.
 *
 * A table may declare filters. Their values are part of that state too, the
 * blank included, and they reach the block only when the person applies or
 * clears them: nothing is asked of the source while a field changes.
 *
 * The page, the cursor, the sort and the filters are also in the address of the page, so
 * that a reload, the back button and a link land on the same page of the
 * list. They are read from it when the page opens and when the person goes
 * back or forward, and the browser is told to write them when the person
 * changes them here. Nothing of the state can be set by the browser directly:
 * every value arrives through a method below, which checks it. A value that
 * is not what it should be is left out, and the table goes on as if it had
 * not come. A cursor is the one value that cannot be checked here: when the
 * API refuses a cursor that came from the address, the table asks once more
 * without it.
 *
 * @internal
 */
final class TableBlockComponent extends BlockComponent
{
    public const string NAME = 'trama-table-block';

    /** The event that tells the browser what the address of the page has to say for this table. */
    public const string ADDRESS_EVENT = 'trama-table-address';

    /** @var class-string<Table>|'' */
    #[Locked]
    public string $tableClass = '';

    /** What comes before the names this table uses in the address: nothing for the first table of a page. */
    #[Locked]
    public string $addressPrefix = '';

    /** The page shown, of a list in numbered pages. */
    #[Locked]
    public int $page = 1;

    /** The cursor of the page shown, of a list paginated by cursor. Null on its first page. */
    #[Locked]
    public ?string $cursor = null;

    /** The column the list is sorted by, or null for the order of the API. */
    #[Locked]
    public ?string $sortedBy = null;

    #[Locked]
    public bool $sortedDescending = false;

    /**
     * Whether the cursor was read from the address, and not handed to the
     * table by its API. A cursor says nothing to the table, so one that a
     * stranger typed cannot be told from a good one before the API is asked.
     */
    #[Locked]
    public bool $cursorIsFromTheAddress = false;

    /**
     * The title in the head of the frame of the table, as its block says, or
     * null for none: its text, its icon drawn and its description.
     *
     * @var ?array{text: string, icon: string, description: ?string}
     */
    #[Locked]
    public ?array $title = null;

    /**
     * The source of the record its rows are of, when its block says one with
     * parent(), or null.
     *
     * @var ?class-string<Source<Model>>
     */
    #[Locked]
    public ?string $parentSource = null;

    /** The id of that record. */
    #[Locked]
    public ?string $parentId = null;

    /** Where what the table holds stands in the height its frame has left, as the classes of each screen; none at the top. Its block says it. */
    #[Locked]
    public string $verticalAlignment = '';

    /** The size of a page the person chose, or null for the size the table gives. */
    #[Locked]
    public ?int $size = null;

    /**
     * The value of each filter the table declares, by its name. The blank is
     * the empty text.
     *
     * @var array<string, string>
     */
    #[Locked]
    public array $filters = [];

    private TableRenderer $tables;

    private ?TableFilters $tableFilters = null;

    /** @var ?list<TextField|SelectField> */
    private ?array $declaredFilters = null;

    private ?TableConfig $config = null;

    /** Whether the filters were set in this request, here or from the address: then the fields of the page follow. */
    private bool $filtersWereSet = false;

    private ?Table $table = null;

    /** Whether the person changed the page or the sort here, in this request: then the address follows. */
    private bool $changedHere = false;

    public function booted(TableRenderer $tables): void
    {
        $this->tables = $tables;
    }

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  class-string<Table>  $tableClass
     * @param  string  $pageRoute  for a table that loads apart, the route its page was drawn on
     * @param  ?array<array-key, mixed>  $query  for a table that loads apart, the query of the address its page opened with; it is checked as any address is
     * @param  string  $verticalAlignment  where what the table holds stands in the height its frame has left, as its block says
     * @param  ?array<array-key, mixed>  $title  the title in the head of its frame, its text, its icon drawn and its description, or null for none
     * @param  array<array-key, mixed>  $routeValues  the values of the address of the page, by their names
     * @param  string  $reference  the key of the reference it shares with other blocks, or the empty text
     * @param  bool  $waiting  whether it waits, as its skeleton, for its reference to be seen
     * @param  ?string  $parentSource  the source of the record its rows are of, from parent()
     * @param  ?string  $parentId  the id of that record
     */
    public function mount(string $panelClass, string $pageClass, string $tableClass, string $addressPrefix = '', string $pageRoute = '', ?array $query = null, string $verticalAlignment = '', ?array $title = null, array $routeValues = [], string $reference = '', bool $waiting = false, ?string $parentSource = null, ?string $parentId = null): void
    {
        $this->routeValues = self::valuesOfTheAddress($routeValues);
        $this->reference = $reference;
        $this->waiting = $waiting;
        $this->parentSource = $parentSource !== null && is_subclass_of($parentSource, Source::class) ? $parentSource : null;
        $this->parentId = $parentId;
        $this->title = TitleViewData::fromArray($title)?->toArray();
        $this->tableClass = $tableClass;
        $this->addressPrefix = $addressPrefix;
        $this->verticalAlignment = self::alignmentNamed($verticalAlignment);

        $this->enter($panelClass, $pageClass, $pageRoute);

        $this->show($this->address()->of($query ?? $this->queryOfThePage(), $addressPrefix));
    }

    /**
     * The order the list starts in, when the person chose none: the one of
     * the table, or the one of its source when the table says none. As a
     * field and whether it is descending, or null for none.
     *
     * @return ?array{string, bool}
     */
    private function startingOrder(): ?array
    {
        $order = $this->config()->request->resolvedSortBy() ?? $this->orderOfTheSource();

        return $order === null ? null : [$order[0], $order[1] === SortDirection::Descending];
    }

    /**
     * The order the source of the table starts its lists in, as its
     * configuration says, or null for a source that says none or does not
     * read an API.
     *
     * @return ?array{string, SortDirection}
     */
    private function orderOfTheSource(): ?array
    {
        $source = $this->table()->source();

        if (! is_subclass_of($source, ApiSource::class)) {
            return null;
        }

        $contract = $this->make(ApiConfigs::class)->of($this->make(ApiSource::contractOf($source)));

        return ApiSource::configOf($source, $contract)->request->resolvedSortBy();
    }

    /**
     * The classes of where what the table holds stands in its height, from
     * what was handed: only the classes of an alignment, on every screen or
     * from one, and none for anything else.
     */
    private static function alignmentNamed(string $alignment): string
    {
        $classes = preg_split('/\s+/', trim($alignment)) ?: [];

        foreach ($classes as $class) {
            if (preg_match('/^trama-(?:(?:small|medium|large|extra-large)-)?vertical-align-(?:top|center|bottom)$/', $class) !== 1) {
                return '';
            }
        }

        return implode(' ', $classes);
    }

    /**
     * The real header of the table, the labels of its filters, and grey rows
     * as many as a page of it has. Nothing is asked of its source, the
     * options of a select included.
     */
    protected function skeleton(array $params, string $loading): View
    {
        $tableClass = $params['tableClass'] ?? null;
        $this->tableClass = is_string($tableClass) && is_subclass_of($tableClass, Table::class) ? $tableClass : '';

        $pagination = $this->config()->pagination;
        $alignment = $params['verticalAlignment'] ?? '';

        return $this->tables->skeleton(
            columns: $this->columns(),
            rows: $this->size ?? $this->config()->request->resolvedPageSize(),
            filters: array_map(static fn (TextField|SelectField $filter): string => $filter->resolvedLabel(), $this->tableFilters()->of($this->table())),
            footer: $pagination->hasControls(),
            labelsInside: $this->config()->filters->hasLabelsInside(),
            // "Apply" always, when the filters apply on it. "Clear" alone, under filters that apply as they change, depends on values the skeleton does not read.
            actions: ! $this->config()->filters->appliesOnChange(),
            loading: $loading,
            title: TitleViewData::fromArray($params['title'] ?? null),
            verticalAlignment: is_string($alignment) ? self::alignmentNamed($alignment) : '',
            // The arrow of the order the list will be in, as the address said it, or the one it starts in.
            sortedBy: $this->sortedBy ?? $this->startingOrder()[0] ?? null,
            sortDirection: ($this->sortedBy !== null ? $this->sortedDescending : ($this->startingOrder()[1] ?? false)) ? SortDirection::Descending : SortDirection::Ascending,
        );
    }

    protected function skeletonParams(): array
    {
        return ['tableClass' => $this->tableClass, 'title' => $this->title, 'verticalAlignment' => $this->verticalAlignment];
    }

    /** Shows a numbered page. What is not a page number changes nothing, and neither does anything for a table with no controls of its pages. */
    public function goToPage(mixed $page): void
    {
        $page = $this->address()->page($page);

        if ($page === null || ! $this->config()->pagination->hasControls()) {
            return;
        }

        $this->page = $page;
        $this->cursor = null;
        $this->changedHere = true;
    }

    /** Shows the page a cursor points to. What is not a cursor changes nothing, and neither does anything for a table with no controls of its pages. */
    public function goToCursor(mixed $cursor): void
    {
        $cursor = $this->address()->cursor($cursor);

        if ($cursor === null || ! $this->config()->pagination->hasControls()) {
            return;
        }

        $this->cursor = $cursor;
        $this->cursorIsFromTheAddress = false;
        $this->page = 1;
        $this->changedHere = true;
    }

    /**
     * Shows pages of another size, from the first page, with the sort and
     * the filters as they were. What is not one of the sizes the table lets
     * the person choose changes nothing.
     */
    public function changeSize(mixed $size): void
    {
        $config = $this->config();
        $size = $this->address()->size($size, $config->pagination->resolvedSizes());

        if ($size === null) {
            return;
        }

        // The size the table gives is not kept, and not written in the address.
        $this->size = $size === $config->request->resolvedPageSize() ? null : $size;
        $this->page = 1;
        $this->cursor = null;
        $this->cursorIsFromTheAddress = false;
        $this->changedHere = true;
    }

    /** How many records a page has: the size the person chose, or the one the table gives. */
    private function pageSize(): int
    {
        return $this->size ?? $this->config()->request->resolvedPageSize();
    }

    /**
     * Sorts by a column, from the first page. A click on the column the list
     * is sorted by turns the direction, and one more takes the sort away: the
     * list is back in the order of the API. A column the table does not show
     * as sortable changes nothing.
     */
    public function sortBy(mixed $column): void
    {
        $column = $this->address()->sort($column, $this->columns());

        if ($column === null) {
            return;
        }

        // What the person sees now: their own order, or the one the list starts in.
        $start = $this->startingOrder();
        [$shownBy, $shownDescending] = $this->sortedBy !== null ? [$this->sortedBy, $this->sortedDescending] : ($start ?? [null, false]);

        [$by, $descending] = match (true) {
            $shownBy !== $column => [$column, false],
            // The order the list starts in, turned the other way.
            $this->sortedBy === null => [$column, ! $shownDescending],
            ! $shownDescending => [$column, true],
            // A sort taken off: back to the order the list starts in.
            default => [null, false],
        };

        // The order the list starts in is never kept, nor written in the address: it is there whenever nothing else is.
        [$this->sortedBy, $this->sortedDescending] = $start !== null && $by === $start[0] && $descending === $start[1] ? [null, false] : [$by, $descending];

        $this->page = 1;
        $this->cursor = null;
        $this->changedHere = true;
    }

    /**
     * Applies the filters, with the value the person gave each: once, with
     * every filter, from the first page, with the sort as it was. Each value
     * goes through its field, and what is not a value of it is the blank.
     */
    public function applyFilters(mixed $values): void
    {
        $this->filters = $this->tableFilters()->fromThePerson($this->declaredFilters(), $values);

        $this->toTheFirstPageWithOtherFilters();
    }

    /** Puts every filter at the blank, from the first page: the list shows everything again. */
    public function clearFilters(): void
    {
        $this->filters = $this->tableFilters()->blank($this->declaredFilters());

        $this->toTheFirstPageWithOtherFilters();
    }

    /**
     * The person went back or forward in the browser: the table shows what
     * the address says now. It arrives under the plain names, and is checked
     * as it is when the page opens.
     */
    public function showFromAddress(mixed $address): void
    {
        $this->show($this->address()->of(is_array($address) ? $address : [], ''));

        // The fields of the page show what the address said.
        $this->filtersWereSet = true;
    }

    /** In the record, a table block is known by the table it shows. */
    protected function recordedAs(): string
    {
        return $this->tableClass;
    }

    protected function draw(): View
    {
        $table = $this->table();
        $columns = $this->columns();

        // A column that stopped being sortable since the state was written sorts nothing.
        if ($this->address()->sort($this->sortedBy, $columns) === null) {
            $this->sortedBy = null;
            $this->sortedDescending = false;
        }

        // What was kept is read again as the table is now: a filter it no longer declares is gone.
        $this->filters = $this->tableFilters()->kept($this->declaredFilters(), $this->filters);

        $records = $this->records($table);

        // The page no longer exists: there are records, and none here. The table goes back to the last page there is.
        if ($records->items === [] && $records->pagination instanceof Pagination && $records->pagination->total > 0) {
            $last = $this->lastPage($records->pagination, $table);

            if ($last !== $this->page || $this->cursor !== null) {
                $this->page = $last;
                $this->cursor = null;

                $records = $this->records($table);
            }
        }

        $config = $this->config();

        if ($this->changedHere) {
            $written = $this->address()->write($this->addressPrefix, $this->page, $this->cursor, $this->sortedBy, $this->sortedDescending);

            // A table that lets the person choose the size of a page writes it, when it is not the size the table gives.
            if ($config->pagination->resolvedSizes() !== []) {
                $written[$this->addressPrefix.'size'] = $this->size === null ? null : (string) $this->size;
            }

            $this->dispatch(self::ADDRESS_EVENT, query: [
                // A table with no controls of its pages writes nothing of a page.
                ...($config->pagination->hasControls() ? $written : array_diff_key($written, [$this->addressPrefix.'page' => 0, $this->addressPrefix.'cursor' => 0])),
                // The filters are written when they were applied or cleared, not by a page change or a sort:
                // an option that only came selected writes nothing.
                ...($this->filtersWereSet ? $this->tableFilters()->address($this->declaredFilters(), $this->filters, $this->addressPrefix) : []),
            ]);
        }

        if ($this->filtersWereSet) {
            $this->dispatch(TableFilters::EVENT, key: $this->addressPrefix, values: $this->filters);
        }

        $clear = new ServerCall('clearFilters');

        // The arrow is of the order the list is in: the person's, or the one it starts in.
        [$shownBy, $shownDescending] = $this->sortedBy !== null ? [$this->sortedBy, $this->sortedDescending] : ($this->startingOrder() ?? [null, false]);

        return $this->tables->render(
            columns: $columns,
            rows: $records->items,
            sortedBy: $shownBy,
            sortDirection: $shownDescending ? SortDirection::Descending : SortDirection::Ascending,
            sortMethod: 'sortBy',
            emptyState: match (true) {
                $records->items !== [] => new EmptyStateViewData('', null),
                // Empty because of its filters: a fixed message, and a way to clear them. A filter counts when it has a value, wherever it came from.
                $this->tableFilters()->used($this->filters) !== [] => $this->tableFilters()->noResults($clear),
                default => $this->emptyState($table),
            },
            pagination: $config->pagination->hasControls() ? $records->pagination : null,
            sizes: $config->pagination->resolvedSizes() === [] ? null : new PageSizesViewData($config->pagination->resolvedSizes(), $this->pageSize(), 'changeSize', $this->addressPrefix.'size'),
            addressPrefix: $this->addressPrefix,
            filters: $this->tableFilters()->viewData($this->declaredFilters(), $this->filters, $this->addressPrefix, 'applyFilters', [], $clear, $config->filters->appliesOnChange(), $config->filters->hasLabelsInside()),
            verticalAlignment: $this->verticalAlignment,
            title: TitleViewData::fromArray($this->title),
        );
    }

    /**
     * Takes the page, the cursor and the sort from what an address says, one
     * checked value at a time. What is missing, or is not what it should be,
     * leaves the table as it opens with no address at all.
     *
     * @param  array{page: mixed, cursor: mixed, sort: mixed, dir: mixed, filter: mixed, size: mixed}  $values
     */
    private function show(array $values): void
    {
        $this->filters = $this->tableFilters()->fromTheAddress($this->declaredFilters(), $values['filter']);

        // A table with no controls of its pages reads nothing of a page: it shows its first one.
        $controls = $this->config()->pagination->hasControls();

        $this->cursor = $controls ? $this->address()->cursor($values['cursor']) : null;
        $this->cursorIsFromTheAddress = $this->cursor !== null;
        $this->page = $this->cursor === null && $controls ? ($this->address()->page($values['page']) ?? 1) : 1;
        $this->sortedBy = $this->address()->sort($values['sort'], $this->columns());
        $this->sortedDescending = $this->sortedBy !== null && $this->address()->descending($values['dir']);

        // Only a size the person may choose is read, and the one the table gives is as if none were said.
        $size = $this->address()->size($values['size'], $this->config()->pagination->resolvedSizes());
        $this->size = $size === $this->config()->request->resolvedPageSize() ? null : $size;
    }

    /**
     * @return ModelCollection<Model>
     */
    private function records(Table $table): ModelCollection
    {
        // Until the person sorts by a column, the order the table starts in, or none: then the one of its source.
        [$orderBy, $orderDir] = $this->sortedBy !== null
            ? [$this->sortedBy, $this->sortedDescending ? SortDirection::Descending : SortDirection::Ascending]
            : ($this->config()->request->resolvedSortBy() ?? [null, SortDirection::Ascending]);

        $criteria = new Criteria(
            // The record the rows are of, read once in this request for every block of its reference.
            parentModel: $this->parentSource === null || $this->parentId === null ? null : $this->recordOf(new RecordReference($this->parentSource, $this->parentId)),
            filters: $this->tableFilters()->used($this->filters),
            orderBy: $orderBy,
            orderDir: $orderDir,
            page: $this->page,
            pageSize: $this->pageSize(),
            cursor: $this->cursor,
        );

        try {
            return $this->ask(
                fn (?Session $session): ModelCollection => $this->source($table->source(), $session)->list($criteria),
            );
        } catch (ApiException $refused) {
            if (! $this->isARefusedCursorOfTheAddress($refused)) {
                throw $refused;
            }
        }

        // The cursor a stranger typed is ignored, as any other value of the address: the list opens on its first page.
        $this->cursor = null;
        $this->cursorIsFromTheAddress = false;
        $this->page = 1;

        return $this->records($table);
    }

    /**
     * Whether the API refused the request because of a cursor that came from
     * the address. The cursor has to be one the address gave, never one the
     * API handed over: that one is a fault, and stays one. And the refusal
     * has to be about the request: a session that ended and a person who may
     * not see the list follow their own rules, and an API that failed or did
     * not answer has not refused anything.
     */
    private function isARefusedCursorOfTheAddress(ApiException $refused): bool
    {
        return $this->cursor !== null
            && $this->cursorIsFromTheAddress
            && ! $refused instanceof UnauthenticatedException
            && ! $refused instanceof ForbiddenException
            && $refused->status >= 400
            && $refused->status < 500;
    }

    /** The last page a numbered list has, by what its API counted. */
    private function lastPage(Pagination $pagination, Table $table): int
    {
        if ($pagination->totalPages > 0) {
            return $pagination->totalPages;
        }

        $size = $pagination->pageSize > 0 ? $pagination->pageSize : $this->pageSize();

        return max(1, (int) ceil($pagination->total / $size));
    }

    private function emptyState(Table $table): EmptyStateViewData
    {
        $emptyState = $table->emptyState(new EmptyStateFactory, $this->context());

        return new EmptyStateViewData(
            title: $emptyState->title,
            description: $emptyState->description,
            icon: $emptyState->icon === null ? null : new HtmlString($emptyState->icon->html(IconSize::Large)),
        );
    }

    /** Other filters are another list: it starts at its first page. The sort stays. */
    private function toTheFirstPageWithOtherFilters(): void
    {
        $this->page = 1;
        $this->cursor = null;
        $this->cursorIsFromTheAddress = false;
        $this->changedHere = true;
        $this->filtersWereSet = true;
    }

    /**
     * The filters the table declares. Here is where a table is refused, on
     * the update of its block, for a filter that is not a text or a select.
     *
     * @return list<TextField|SelectField>
     */
    private function declaredFilters(): array
    {
        if ($this->declaredFilters !== null) {
            return $this->declaredFilters;
        }

        $filters = $this->tableFilters()->of($this->table());

        // A select whose options come from a source reads them now: what comes from the address or from the
        // person is checked against them. A block its middleware stopped asks nothing, and draws nothing either.
        try {
            foreach ($filters as $filter) {
                $from = $filter instanceof SelectField ? $filter->optionsSource() : null;

                if ($filter instanceof SelectField && $from !== null) {
                    $this->ask(fn (?Session $session) => $this->sourceOptions()->read($filter, $this->source($from->sourceClass, $session), $this->panelClass, $this->request()));
                }
            }
        } catch (BlockStopped) {
            // Nothing to read for a block that runs nothing.
        }

        return $this->declaredFilters = $filters;
    }

    /**
     * The choices of the table, read once. Here is where a table is refused,
     * on the update of its block, for a choice that makes no sense.
     */
    private function config(): TableConfig
    {
        return $this->config ??= $this->make(TableConfigs::class)->of($this->table());
    }

    private function sourceOptions(): SourceOptions
    {
        return $this->make(SourceOptions::class);
    }

    /** What knows the filters of a table. As the address, it is needed from the moment the block is placed. */
    private function tableFilters(): TableFilters
    {
        return $this->tableFilters ??= $this->make(TableFilters::class);
    }

    /** What reads and writes the address. It is needed from the moment the block is placed, before anything else is handed to it. */
    private function address(): TableAddress
    {
        return new TableAddress;
    }

    private function table(): Table
    {
        if (! is_subclass_of($this->tableClass, Table::class)) {
            throw new LogicException("The table block was given [{$this->tableClass}], and it does not extend Table.");
        }

        return $this->table ??= $this->make($this->tableClass);
    }

    /**
     * @return list<Column<object>>
     */
    private function columns(): array
    {
        return $this->table()->columns(new ColumnFactory);
    }
}
