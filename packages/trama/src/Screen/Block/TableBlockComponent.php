<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use LogicException;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\ForbiddenException;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Data\Criteria;
use Trama\Data\Model;
use Trama\Data\ModelCollection;
use Trama\Data\Pagination;
use Trama\Data\Session;
use Trama\Data\SortDirection;
use Trama\Screen\Form\SelectField;
use Trama\Screen\Form\TextField;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Page\Page;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Table\Column;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\ServerCall;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableAddress;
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
     * The value of each filter the table declares, by its name. The blank is
     * the empty text.
     *
     * @var array<string, string>
     */
    #[Locked]
    public array $filters = [];

    private TableRenderer $tables;

    private IconRenderer $icons;

    private ?TableFilters $tableFilters = null;

    /** @var ?list<TextField|SelectField> */
    private ?array $declaredFilters = null;

    /** Whether the filters were set in this request, here or from the address: then the fields of the page follow. */
    private bool $filtersWereSet = false;

    private ?Table $table = null;

    /** Whether the person changed the page or the sort here, in this request: then the address follows. */
    private bool $changedHere = false;

    public function booted(TableRenderer $tables, IconRenderer $icons): void
    {
        $this->tables = $tables;
        $this->icons = $icons;
    }

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  class-string<Table>  $tableClass
     */
    public function mount(string $panelClass, string $pageClass, string $tableClass, string $addressPrefix = ''): void
    {
        $this->tableClass = $tableClass;
        $this->addressPrefix = $addressPrefix;

        $this->enter($panelClass, $pageClass);

        $this->show($this->address()->of($this->queryOfThePage(), $addressPrefix));
    }

    /** Shows a numbered page. What is not a page number changes nothing. */
    public function goToPage(mixed $page): void
    {
        $page = $this->address()->page($page);

        if ($page === null) {
            return;
        }

        $this->page = $page;
        $this->cursor = null;
        $this->changedHere = true;
    }

    /** Shows the page a cursor points to. What is not a cursor changes nothing. */
    public function goToCursor(mixed $cursor): void
    {
        $cursor = $this->address()->cursor($cursor);

        if ($cursor === null) {
            return;
        }

        $this->cursor = $cursor;
        $this->cursorIsFromTheAddress = false;
        $this->page = 1;
        $this->changedHere = true;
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

        [$this->sortedBy, $this->sortedDescending] = match (true) {
            $this->sortedBy !== $column => [$column, false],
            ! $this->sortedDescending => [$column, true],
            default => [null, false],
        };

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

        if ($this->changedHere) {
            $this->dispatch(self::ADDRESS_EVENT, query: [
                ...$this->address()->write($this->addressPrefix, $this->page, $this->cursor, $this->sortedBy, $this->sortedDescending),
                // The filters are written when they were applied or cleared, not by a page change or a sort:
                // an option that only came selected writes nothing.
                ...($this->filtersWereSet ? $this->tableFilters()->address($this->declaredFilters(), $this->filters, $this->addressPrefix) : []),
            ]);
        }

        if ($this->filtersWereSet) {
            $this->dispatch(TableFilters::EVENT, key: $this->addressPrefix, values: $this->filters);
        }

        $clear = new ServerCall('clearFilters');

        return $this->tables->render(
            columns: $columns,
            rows: $records->items,
            sortedBy: $this->sortedBy,
            sortDirection: $this->sortedDescending ? SortDirection::Descending : SortDirection::Ascending,
            sortMethod: 'sortBy',
            emptyState: match (true) {
                $records->items !== [] => new EmptyStateViewData('', null),
                // Empty because of its filters: a fixed message, and a way to clear them. A filter counts when it has a value, wherever it came from.
                $this->tableFilters()->used($this->filters) !== [] => $this->tableFilters()->noResults($clear),
                default => $this->emptyState($table),
            },
            pagination: $records->pagination,
            addressPrefix: $this->addressPrefix,
            filters: $this->tableFilters()->viewData($this->declaredFilters(), $this->filters, $this->addressPrefix, 'applyFilters', [], $clear),
        );
    }

    /**
     * Takes the page, the cursor and the sort from what an address says, one
     * checked value at a time. What is missing, or is not what it should be,
     * leaves the table as it opens with no address at all.
     *
     * @param  array{page: mixed, cursor: mixed, sort: mixed, dir: mixed, filter: mixed}  $values
     */
    private function show(array $values): void
    {
        $this->filters = $this->tableFilters()->fromTheAddress($this->declaredFilters(), $values['filter']);

        $this->cursor = $this->address()->cursor($values['cursor']);
        $this->cursorIsFromTheAddress = $this->cursor !== null;
        $this->page = $this->cursor === null ? ($this->address()->page($values['page']) ?? 1) : 1;
        $this->sortedBy = $this->address()->sort($values['sort'], $this->columns());
        $this->sortedDescending = $this->sortedBy !== null && $this->address()->descending($values['dir']);
    }

    /**
     * @return ModelCollection<Model>
     */
    private function records(Table $table): ModelCollection
    {
        $criteria = new Criteria(
            filters: $this->tableFilters()->used($this->filters),
            orderBy: $this->sortedBy,
            orderDir: $this->sortedDescending ? SortDirection::Descending : SortDirection::Ascending,
            page: $this->page,
            pageSize: $table->pageSize(),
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

        $size = $pagination->pageSize > 0 ? $pagination->pageSize : max(1, $table->pageSize());

        return max(1, (int) ceil($pagination->total / $size));
    }

    private function emptyState(Table $table): EmptyStateViewData
    {
        $emptyState = $table->emptyState(new EmptyStateFactory, $this->context());

        return new EmptyStateViewData(
            title: $emptyState->title,
            description: $emptyState->description,
            icon: $emptyState->icon === null ? null : $this->icons->render($emptyState->icon, IconSize::Large),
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
        return $this->declaredFilters ??= $this->tableFilters()->of($this->table());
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
