<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Trama\Data\Api\ApiConfigs;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Pagination;
use Trama\Data\SortDirection;
use Trama\Screen\Form\SelectField;
use Trama\Screen\Form\TextField;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInModal;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\NextStep\OpenInSlideOver;
use Trama\Screen\NextStep\PageAddresses;
use Trama\Screen\Page\PageOver;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Part\TitleViewData;
use Trama\Screen\Table\Column;
use Trama\Screen\Table\ColumnException;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\PageSizesViewData;
use Trama\Screen\Table\RowLeads;
use Trama\Screen\Table\ServerCall;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableAddress;
use Trama\Screen\Table\TableConfig;
use Trama\Screen\Table\TableConfigs;
use Trama\Screen\Table\TableFilters;
use Trama\Screen\Table\TableRenderer;

/**
 * A component that shows a table: what it keeps of it, the page or the
 * cursor, the sort, the size and the filters, how each changes, and how the
 * table is drawn from them. The table block of a page and a table of the
 * gallery are both this: what tells them apart is where the table, its
 * records and its address come from, which each says below.
 *
 * Nothing of the state can be set by the browser directly: every value
 * arrives through a method here, which checks it. A value that is not what
 * it should be is left out, and the table goes on as if it had not come.
 *
 * @internal
 */
trait ShowsATable
{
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

    private ?TableFilters $tableFilters = null;

    /** @var ?list<TextField|SelectField> */
    private ?array $declaredFilters = null;

    private ?TableConfig $config = null;

    /** Whether the filters were set in this request, here or from the address: then the fields of the page follow. */
    private bool $filtersWereSet = false;

    private ?Table $table = null;

    /**
     * The order the list starts in, once read in this request: null for
     * none, false until it is read.
     *
     * @var array{string, bool}|false|null
     */
    private array|false|null $startingOrder = false;

    /** Whether the person changed the page or the sort here, in this request: then the address follows. */
    private bool $changedHere = false;

    /** The table this shows, built once in a request. */
    abstract protected function tableShown(): Table;

    /**
     * One page of the records, as the source of the table answers these
     * criteria, asked with the context of whoever shows the table.
     *
     * @param  ?Model  $parent  the record the rows are of, which the source reads as the parent of its context
     * @return ModelCollection<Model>
     */
    abstract protected function listed(Table $table, Criteria $criteria, ?Model $parent): ModelCollection;

    /**
     * Reads the options of a select of the filters whose options come from a
     * source.
     *
     * @param  class-string  $sourceClass
     */
    abstract protected function readOptions(SelectField $select, string $sourceClass): void;

    /** The record the rows are of, or null for a table of no record. */
    abstract protected function recordTheRowsAreOf(): ?Model;

    /** The title in the head of its frame, or null for none. */
    abstract protected function titleShown(): ?TitleViewData;

    /** Where what the table holds stands in the height its frame has left, as the classes of each screen; the empty text at the top. */
    abstract protected function alignmentShown(): string;

    /**
     * What the address of the page has to say for this table now, after the
     * person changed its page, its sort, its size or its filters here.
     *
     * @param  array<string, mixed>  $query
     */
    abstract protected function writeTheAddress(array $query): void;

    /**
     * The panel the table is shown in: a row that opens a page finds the
     * address of that page among the routes of this panel. Null for a table
     * shown outside any panel, as a story of the gallery drawn by itself:
     * there is no address to find, and its rows open nothing.
     *
     * @return ?class-string<Panel>
     */
    abstract protected function panelShown(): ?string;

    /**
     * What draws the actions of a row, or null for a table that draws none.
     *
     * @return ?Closure(Model): ?Htmlable
     */
    abstract protected function rowActionsShown(Table $table): ?Closure;

    /** The modal of the action of a row being asked, or null. */
    abstract protected function actionModalShown(): ?Htmlable;

    /**
     * The block a page opened over the list reloads with what it does: the
     * place of this table on its page, or -1 for a table shown outside a page.
     */
    abstract protected function openerOfAPageOver(): int;

    /** What comes before the ids of the table: a table of a page opened over another has ids of its own. */
    abstract protected function idPrefix(): string;

    /** Whether the table keeps its page, its sort and its filters in the address of the page. */
    abstract protected function keepsTheAddress(): bool;

    /**
     * The context of whoever shows the table, which its source is asked with.
     *
     * @param  ?Model  $parentModel  the record the rows are of, for the source of those rows
     * @return DataContext<Model>
     */
    abstract protected function context(?Model $parentModel = null): DataContext;

    /**
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @return T
     */
    abstract protected function make(string $class): object;

    /**
     * The order the list starts in, when the person chose none: the one of
     * the table, or the one of its source when the table says none. As a
     * field and whether it is descending, or null for none.
     *
     * @return ?array{string, bool}
     */
    private function startingOrder(): ?array
    {
        if ($this->startingOrder !== false) {
            return $this->startingOrder;
        }

        $order = $this->config()->request->resolvedSortBy() ?? $this->orderOfTheSource();

        return $this->startingOrder = $order === null ? null : [$order[0], $order[1] === SortDirection::Descending];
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
     * The real header of the table, the labels of its filters, and grey rows
     * as many as a page of it has. Nothing is asked of its source, the
     * options of a select included.
     */
    private function tableSkeleton(string $loading): View
    {
        $pagination = $this->config()->pagination;

        return $this->make(TableRenderer::class)->skeleton(
            columns: $this->columns(),
            rows: $this->size ?? $this->config()->request->resolvedPageSize(),
            filters: array_map(static fn (TextField|SelectField $filter): string => $filter->resolvedLabel(), $this->tableFilters()->of($this->table())),
            footer: $pagination->hasControls(),
            labelsInside: $this->config()->filters->hasLabelsInside(),
            // "Apply" always, when the filters apply on it. "Clear" alone, under filters that apply as they change, depends on values the skeleton does not read.
            actions: ! $this->config()->filters->appliesOnChange(),
            loading: $loading,
            title: $this->titleShown(),
            verticalAlignment: $this->alignmentShown(),
            // The arrow of the order the list will be in, as the address said it, or the one it starts in.
            sortedBy: $this->sortedBy ?? $this->startingOrder()[0] ?? null,
            sortDirection: ($this->sortedBy !== null ? $this->sortedDescending : ($this->startingOrder()[1] ?? false)) ? SortDirection::Descending : SortDirection::Ascending,
        );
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
     * The table as it is now: its records read again, the page it shows
     * still there, and the address and the fields of the filters told what
     * changed here.
     */
    private function drawTable(): View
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

            $this->writeTheAddress([
                // A table with no controls of its pages writes nothing of a page.
                ...($config->pagination->hasControls() ? $written : array_diff_key($written, [$this->addressPrefix.'page' => 0, $this->addressPrefix.'cursor' => 0])),
                // The filters are written when they were applied or cleared, not by a page change or a sort:
                // an option that only came selected writes nothing.
                ...($this->filtersWereSet ? $this->tableFilters()->address($this->declaredFilters(), $this->filters, $this->addressPrefix) : []),
            ]);
        }

        if ($this->filtersWereSet) {
            $this->dispatch(TableFilters::EVENT, key: $this->idPrefix().$this->addressPrefix, values: $this->filters);
        }

        $clear = new ServerCall('clearFilters');

        // The arrow is of the order the list is in: the person's, or the one it starts in.
        [$shownBy, $shownDescending] = $this->sortedBy !== null ? [$this->sortedBy, $this->sortedDescending] : ($this->startingOrder() ?? [null, false]);

        try {
            return $this->make(TableRenderer::class)->render(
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
                sizes: $config->pagination->resolvedSizes() === [] ? null : new PageSizesViewData($config->pagination->resolvedSizes(), $this->pageSize(), 'changeSize', $this->idPrefix().$this->addressPrefix.'size'),
                addressPrefix: $this->keepsTheAddress() ? $this->addressPrefix : null,
                filters: $this->tableFilters()->viewData($this->declaredFilters(), $this->filters, $this->idPrefix().$this->addressPrefix, 'applyFilters', [], $clear, $config->filters->appliesOnChange(), $config->filters->hasLabelsInside()),
                verticalAlignment: $this->alignmentShown(),
                title: $this->titleShown(),
                rowAddress: $this->whereARowLeads($table),
                rowActions: $this->rowActionsOf($table),
                modal: $this->actionModalShown(),
                idPrefix: $this->idPrefix(),
            );
        } catch (ColumnException $refused) {
            // The column does not know its table: the table says its own name as it passes the refusal on.
            throw $refused->ofTheTable($table::class);
        }
    }

    /**
     * What answers where a click on a row leads: the table is asked for each
     * row, with the row as the record of its context. A step that opens a
     * page becomes the address of that page, written in the row when it is
     * drawn; a step that opens a page over the list becomes that address and
     * what the server signed to open it. A row whose step does nothing has no
     * address.
     *
     * @return Closure(array<string, mixed>|Model): ?RowLeads
     */
    private function whereARowLeads(Table $table): Closure
    {
        $context = $this->context($this->recordTheRowsAreOf());
        $nextStep = new NextStepFactory;
        // One for this drawing: the route of a page is looked for once, however many rows open it.
        $addresses = $this->make(PageAddresses::class);
        $over = $this->make(PageOver::class);
        $panelClass = $this->panelShown();
        $opener = $this->openerOfAPageOver();

        return static function (array|Model $row) use ($table, $context, $nextStep, $addresses, $over, $panelClass, $opener): ?RowLeads {
            if (! $row instanceof Model || $panelClass === null) {
                return null;
            }

            $step = $table->onRowClick(new DataContext($context->session, $row, $context->parentModel, $context->routeValues), $nextStep);
            $where = 'onRowClick() of ['.$table::class.']';

            return match (true) {
                $step instanceof OpenInPage => new RowLeads($addresses->of($panelClass, $step, $where)),
                $step instanceof OpenInModal, $step instanceof OpenInSlideOver => new RowLeads(
                    $addresses->of($panelClass, new OpenInPage($step->pageClass, $step->values), $where),
                    $over->sign($panelClass, $step, $opener, $where, $addresses),
                ),
                default => null,
            };
        };
    }

    /**
     * What draws the actions of a row: the ones its table answers for it, or
     * nothing for a table that has none.
     *
     * @return ?Closure(array<string, mixed>|Model): ?Htmlable
     */
    private function rowActionsOf(Table $table): ?Closure
    {
        $shown = $this->rowActionsShown($table);

        return $shown === null ? null : static fn (array|Model $row): ?Htmlable => $row instanceof Model ? $shown($row) : null;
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
        // Until the person sorts by a column, the order the list starts in: the one of the table, or of its source.
        // The same order draws the arrow of the header.
        [$orderBy, $descending] = $this->sortedBy !== null ? [$this->sortedBy, $this->sortedDescending] : ($this->startingOrder() ?? [null, false]);
        $orderDir = $descending ? SortDirection::Descending : SortDirection::Ascending;

        $criteria = new Criteria(
            filters: $this->tableFilters()->used($this->filters),
            orderBy: $orderBy,
            orderDir: $orderDir,
            page: $this->page,
            pageSize: $this->pageSize(),
            cursor: $this->cursor,
        );

        // The record the rows are of, read once in this request for every block of its reference.
        return $this->listed($table, $criteria, $this->recordTheRowsAreOf());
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

        return EmptyStateViewData::of($emptyState);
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
        // person is checked against them.
        foreach ($filters as $filter) {
            $from = $filter instanceof SelectField ? $filter->optionsSource() : null;

            if ($filter instanceof SelectField && $from !== null) {
                $this->readOptions($filter, $from->sourceClass);
            }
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
        return $this->table ??= $this->tableShown();
    }

    /**
     * @return list<Column<object>>
     */
    private function columns(): array
    {
        return $this->table()->columns(new ColumnFactory);
    }
}
