<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Factory;
use Trama\Data\CursorPagination;
use Trama\Data\Model;
use Trama\Data\Pagination;
use Trama\Data\SortDirection;
use Trama\Screen\Part\TitleViewData;
use Trama\Texts;

/**
 * Draws a table: builds what its view receives and hands it over as $data.
 *
 * @internal
 */
final readonly class TableRenderer
{
    /** The method of the server that shows a numbered page, called with its number. */
    public const string PAGE_METHOD = 'goToPage';

    /** The method of the server that shows the page a cursor points to, called with that cursor. */
    public const string CURSOR_METHOD = 'goToCursor';

    public function __construct(
        private Factory $view,
        private Translator $translator,
    ) {}

    /**
     * @param  list<Column<object>>  $columns
     * @param  list<array<string, mixed>|Model>  $rows  models, or arrays with an "id", which names the row
     * @param  ?string  $sortMethod  the method of the server that sorts, called with the name of a column, or null when nothing sorts yet
     * @param  Pagination|CursorPagination|null  $pagination  what the source answered about pages: its type decides what is drawn, and null draws nothing
     * @param  ?string  $addressPrefix  what comes before the names the table uses in the address of its page, or null when it keeps nothing there
     * @param  ?TableFiltersViewData  $filters  the row of filters above the table, or null for a table with none
     * @param  ?PageSizesViewData  $sizes  the sizes of a page the person may choose, or null when they do not choose
     * @param  string  $verticalAlignment  where what the table holds stands in the height its frame has left, as the classes of each screen, the empty text at the top
     * @param  ?Closure(array<string, mixed>|Model): ?RowLeads  $rowAddress  where a click on a row leads, or null for a row that opens nothing; null when no row opens anything
     * @param  ?Closure(array<string, mixed>|Model): ?Htmlable  $rowActions  the buttons of the actions of a row, or null for none; null for a table with no actions
     * @param  ?Htmlable  $modal  the modal of the action being asked, or null
     * @param  string  $idPrefix  what comes before the ids of the table, so two tables of the same name on two layers do not share them
     */
    public function render(
        array $columns,
        array $rows,
        ?string $sortedBy,
        SortDirection $sortDirection,
        ?string $sortMethod,
        EmptyStateViewData $emptyState,
        Pagination|CursorPagination|null $pagination = null,
        ?string $addressPrefix = null,
        ?TableFiltersViewData $filters = null,
        ?PageSizesViewData $sizes = null,
        string $verticalAlignment = '',
        ?TitleViewData $title = null,
        ?Closure $rowAddress = null,
        ?Closure $rowActions = null,
        ?Htmlable $modal = null,
        string $idPrefix = '',
    ): View {
        $headers = [];

        foreach ($columns as $column) {
            $headers[] = new ColumnHeaderViewData(
                name: $column->name,
                label: $column->resolvedLabelPart()->inline("the column [{$column->name}]"),
                classes: $column->resolvedLabelPart()->style->textClasses(),
                sorted: $sortedBy === $column->name ? $sortDirection : null,
                sort: $column->isSortable() && $sortMethod !== null ? new ServerCall($sortMethod, $column->name) : null,
            );
        }

        // The actions of each row, drawn first: the table has a column for them when a row has one.
        $actions = $rowActions === null ? [] : array_map($rowActions, $rows);
        $hasActions = array_filter($actions) !== [];

        if ($hasActions) {
            $headers[] = new ColumnHeaderViewData('', new HtmlString('<span class="fi-sr-only">'.e($this->translator->get('trama::action.column')).'</span>'), 'trama-ta-actions-header', null, null);
        }

        $drawn = [];

        // The view of a cell is found and compiled once for each column, not once for each cell.
        $draw = array_map(fn (Column $column): Closure => $this->cellDrawer($column->view()), $columns);

        foreach ($rows as $position => $row) {
            $cells = [];
            $alignments = [];

            foreach ($columns as $index => $column) {
                // A column of a value reads more of the row than its value: its function receives the row.
                $cells[] = $draw[$index](match (true) {
                    $column instanceof ValueColumn => $column->cellOf($row),
                    // A raw column draws from the whole row.
                    $column instanceof RawColumn => $column->cellOf($row),
                    default => $column->viewData(data_get($row, $column->name)),
                });
                $alignments[] = $column instanceof ValueColumn || $column instanceof RawColumn ? $column->cellClasses() : '';
            }

            // The actions stand at the end of the row, above its link.
            if ($hasActions) {
                $cells[] = $actions[$position] ?? new HtmlString('');
                $alignments[] = 'trama-ta-actions-cell';
            }

            $id = $row instanceof Model ? $row->id : ($row['id'] ?? $position);

            $key = is_scalar($id) ? (string) $id : (string) $position;
            $leads = $rowAddress === null ? null : $rowAddress($row);

            $drawn[] = $leads === null
                ? new RowViewData(key: $key, cells: $cells, alignments: $alignments)
                // Named by its place, not by its id: an id of a record may hold what an id of HTML may not.
                : $this->rowThatOpens($key, $cells, $alignments, $leads, "trama-row-{$idPrefix}{$addressPrefix}{$position}");
        }

        /** @var view-string $view */
        $view = 'trama::table.index';

        return $this->view->make($view, [
            'data' => new TableViewData(
                columns: $headers,
                rows: $drawn,
                emptyState: $emptyState,
                pagination: match (true) {
                    $pagination instanceof Pagination => $this->numberedPages($pagination, count($drawn), $sizes),
                    $pagination instanceof CursorPagination => $this->pagesByCursor($pagination, $sizes, $drawn !== []),
                    // A list the API did not cut in pages: it fits in this size, and may stop fitting in a smaller one.
                    default => $this->pagesByCursor(new CursorPagination(null, null), $sizes, $drawn !== []),
                },
                addressPrefix: $addressPrefix,
                filters: $filters,
                verticalAlignment: $verticalAlignment,
                title: $title,
                modal: $modal,
            ),
        ]);
    }

    /**
     * A row that opens a page: a real link, with its address, laid over each
     * of its cells, so the whole row answers the pointer as a link does, a
     * new tab included. The link of the first cell is the link of the row:
     * the keyboard reaches it, and a screen reader reads it with the name of
     * what that cell holds. The others repeat it for the pointer alone, out
     * of the way of both. A row that opens a page over the list says so on
     * the link of the row, with what the server signed for it: a plain click
     * opens the page over the list, and a new tab opens the page. Written
     * here, as text already escaped, and not by a view: it is repeated for
     * every cell of every row.
     *
     * @param  list<Htmlable>  $cells
     * @param  list<string>  $alignments
     */
    private function rowThatOpens(string $key, array $cells, array $alignments, RowLeads $leads, string $labelId): RowViewData
    {
        $href = e($leads->href);
        $labelId = e($labelId);
        $over = $leads->over === null ? '' : ' data-trama-over="'.e($leads->over).'"';
        $forThePointer = "<a class=\"trama-ta-row-link\" href=\"{$href}\" tabindex=\"-1\" aria-hidden=\"true\"></a>";

        return new RowViewData(
            key: $key,
            cells: $cells,
            alignments: $alignments,
            classes: ' fi-clickable trama-ta-row-opens',
            label: " id=\"{$labelId}\"",
            links: $cells === [] ? [] : [
                "<a class=\"trama-ta-row-link\" href=\"{$href}\" aria-labelledby=\"{$labelId}\"{$over}></a>",
                ...array_fill(0, count($cells) - 1, $forThePointer),
            ],
        );
    }

    /**
     * The skeleton of a table that loads apart: its real header and grey rows,
     * as many as a page of it has, in the frame it will have. What does not
     * depend on the records is already there: the names of the columns and of
     * the filters. Nothing in it can be clicked.
     *
     * @param  list<Column<object>>  $columns
     * @param  list<string>  $filters  the label of each filter the table declares
     * @param  bool  $footer  whether the table will have controls of its pages under it
     * @param  bool  $labelsInside  whether the labels of the filters stand inside their boxes
     * @param  bool  $actions  whether "Apply" stands under the filters: when they do not apply as they change
     * @param  string  $verticalAlignment  where what the table holds stands in the height its frame has left, as the classes of each screen, the empty text at the top
     * @param  ?string  $sortedBy  the column the list will be sorted by, whose arrow is drawn as it will be, or null
     */
    public function skeleton(array $columns, int $rows, array $filters, bool $footer, string $loading, bool $labelsInside = false, bool $actions = false, string $verticalAlignment = '', ?string $sortedBy = null, SortDirection $sortDirection = SortDirection::Ascending, ?TitleViewData $title = null): View
    {
        /** @var view-string $view */
        $view = 'trama::table.skeleton';

        return $this->view->make($view, [
            'data' => new TableSkeletonViewData(
                columns: array_map(static fn (Column $column): array => ['label' => $column->resolvedLabelPart()->inline("the column [{$column->name}]"), 'classes' => $column->resolvedLabelPart()->style->textClasses(), 'sortable' => $column->isSortable(), 'sorted' => $column->isSortable() && $sortedBy === $column->name ? $sortDirection : null], $columns),
                rows: max(1, $rows),
                filters: $filters,
                footer: $footer,
                loading: $loading,
                labelsInside: $labelsInside,
                actions: $actions,
                verticalAlignment: $verticalAlignment,
                title: $title,
            ),
        ]);
    }

    /**
     * Numbers and a total: the API counted, so any page is a click away.
     * Nothing is drawn for a list with no records.
     */
    private function numberedPages(Pagination $pagination, int $shown, ?PageSizesViewData $sizes): ?PaginationViewData
    {
        if ($pagination->total < 1) {
            return null;
        }

        $last = max(1, $pagination->totalPages);
        $current = min($last, max(1, $pagination->page));
        $first = ($current - 1) * max(0, $pagination->pageSize) + 1;
        $items = [];

        foreach ($last > 1 ? $this->pagesShown($current, $last) : [] as $page) {
            $items[] = $page === null
                ? new PaginationItemViewData('...', null, null, false)
                : new PaginationItemViewData(
                    label: $this->number($page),
                    description: $this->translator->choice('trama::table.pagination.go_to_page', $page, ['page' => $this->number($page)]),
                    goTo: new ServerCall(self::PAGE_METHOD, (string) $page),
                    current: $page === $current,
                );
        }

        return new PaginationViewData(
            label: $this->text('label'),
            overview: $this->translator->choice('trama::table.pagination.overview', $pagination->total, [
                'first' => $this->number($first),
                'last' => $this->number($first + max(1, $shown) - 1),
                'total' => $this->number($pagination->total),
            ]),
            previousLabel: $this->text('previous'),
            previous: $current > 1 ? new ServerCall(self::PAGE_METHOD, (string) ($current - 1)) : null,
            nextLabel: $this->text('next'),
            next: $current < $last ? new ServerCall(self::PAGE_METHOD, (string) ($current + 1)) : null,
            items: $items,
            sizes: $sizes,
            sizesLabel: $this->text('per_page'),
        );
    }

    /**
     * Previous and next, and nothing else: the API says where they are, and
     * not how many pages there are. Nothing is drawn for a list of one page,
     * unless the person may choose the size of a page: a list that fits in
     * one page may stop fitting in a smaller one.
     */
    private function pagesByCursor(CursorPagination $pagination, ?PageSizesViewData $sizes, bool $hasRows): ?PaginationViewData
    {
        if ($pagination->previous === null && $pagination->next === null && ($sizes === null || ! $hasRows)) {
            return null;
        }

        return new PaginationViewData(
            label: $this->text('label'),
            overview: null,
            previousLabel: $this->text('previous'),
            previous: $pagination->previous === null ? null : new ServerCall(self::CURSOR_METHOD, $pagination->previous),
            nextLabel: $this->text('next'),
            next: $pagination->next === null ? null : new ServerCall(self::CURSOR_METHOD, $pagination->next),
            items: [],
            sizes: $sizes,
            sizesLabel: $this->text('per_page'),
        );
    }

    /**
     * The pages that get a number: the first two, the last two, and two on
     * each side of the current one. Null stands for the pages left out
     * between two of them.
     *
     * @return list<?int>
     */
    private function pagesShown(int $current, int $last): array
    {
        $pages = array_filter(
            array_unique([1, 2, ...range($current - 2, $current + 2), $last - 1, $last]),
            static fn (int $page): bool => $page >= 1 && $page <= $last,
        );

        sort($pages);

        $shown = [];
        $before = 0;

        foreach ($pages as $page) {
            // One page left out is shown, since its number takes the room of the gap.
            if ($page - $before === 2) {
                $shown[] = $page - 1;
            } elseif ($page - $before > 2) {
                $shown[] = null;
            }

            $shown[] = $before = $page;
        }

        return $shown;
    }

    private function number(int $number): string
    {
        $formatted = Number::format($number);

        return is_string($formatted) ? $formatted : (string) $number;
    }

    private function text(string $key): string
    {
        return (new Texts($this->translator))->get("trama::table.pagination.{$key}");
    }

    /**
     * What draws one cell of a column, given what its view receives.
     *
     * A table draws the same small view hundreds of times. Asking the view
     * factory for it each time costs more than drawing it, so a Blade view is
     * compiled once and its compiled file is run for every cell. The view
     * receives $data, and nothing else that views usually share.
     *
     * @return Closure(object): Htmlable
     */
    private function cellDrawer(string $view): Closure
    {
        $path = $this->view->getFinder()->find($view);
        $engine = $this->view->getEngineFromPath($path);

        if (! $engine instanceof CompilerEngine) {
            /** @var view-string $view The analyser does not see the views of a package or of a project. */
            return fn (object $data): Htmlable => new HtmlString($this->view->make($view, ['data' => $data])->render());
        }

        $compiler = $engine->getCompiler();

        if ($compiler->isExpired($path)) {
            $compiler->compile($path);
        }

        $compiled = $compiler->getCompiledPath($path);
        $environment = $this->view;

        return static function (object $data) use ($compiled, $environment): Htmlable {
            $__env = $environment;
            $level = ob_get_level();
            ob_start();

            try {
                include $compiled;

                return new HtmlString((string) ob_get_clean());
            } finally {
                while (ob_get_level() > $level) {
                    ob_end_clean();
                }
            }
        };
    }
}
