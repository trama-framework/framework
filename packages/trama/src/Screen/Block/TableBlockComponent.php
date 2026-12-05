<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use LogicException;
use Trama\Data\Criteria;
use Trama\Data\ModelCollection;
use Trama\Data\Session;
use Trama\Data\SortDirection;
use Trama\Screen\Page\Page;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
use Trama\Screen\Table\Table;
use Trama\Screen\Table\TableRenderer;

/**
 * The block that shows a table: it asks the source of the table for a page of
 * records and draws them.
 *
 * Its state is the class of the table, with the panel and the page every
 * block keeps. The records are read again each time
 * it is drawn, and never kept.
 *
 * @internal
 */
final class TableBlockComponent extends BlockComponent
{
    public const string NAME = 'trama-table-block';

    /** @var class-string<Table>|'' */
    #[Locked]
    public string $tableClass = '';

    private TableRenderer $tables;

    public function booted(TableRenderer $tables): void
    {
        $this->tables = $tables;
    }

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  class-string<Table>  $tableClass
     */
    public function mount(string $panelClass, string $pageClass, string $tableClass): void
    {
        $this->tableClass = $tableClass;

        $this->enter($panelClass, $pageClass);
    }

    /** In the record, a table block is known by the table it shows. */
    protected function recordedAs(): string
    {
        return $this->tableClass;
    }

    protected function draw(): View
    {
        if (! is_subclass_of($this->tableClass, Table::class)) {
            throw new LogicException("The table block was given [{$this->tableClass}], and it does not extend Table.");
        }

        $table = $this->make($this->tableClass);

        $records = $this->ask(
            fn (?Session $session): ModelCollection => $this->source($table->source(), $session)->list(new Criteria),
        );

        return $this->tables->render(
            columns: $table->columns(new ColumnFactory),
            rows: $records->items,
            sortedBy: null,
            sortDirection: SortDirection::Ascending,
            sortMethod: null,
            emptyState: new EmptyStateViewData('No records found.', null),
        );
    }
}
