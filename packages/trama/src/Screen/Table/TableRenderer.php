<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Factory;
use Trama\Data\Model;
use Trama\Data\SortDirection;

/**
 * Draws a table: builds what its view receives and hands it over as $data.
 *
 * @internal
 */
final readonly class TableRenderer
{
    public function __construct(private Factory $view) {}

    /**
     * @param  list<Column<object>>  $columns
     * @param  list<array<string, mixed>|Model>  $rows  models, or arrays with an "id", which names the row
     * @param  ?string  $sortMethod  the method of the server that sorts, called with the name of a column, or null when nothing sorts yet
     */
    public function render(
        array $columns,
        array $rows,
        ?string $sortedBy,
        SortDirection $sortDirection,
        ?string $sortMethod,
        EmptyStateViewData $emptyState,
    ): View {
        $headers = [];

        foreach ($columns as $column) {
            $headers[] = new ColumnHeaderViewData(
                name: $column->name,
                label: $column->resolvedLabel(),
                sorted: $sortedBy === $column->name ? $sortDirection : null,
                sort: $column->isSortable() && $sortMethod !== null ? new ServerCall($sortMethod, $column->name) : null,
            );
        }

        $drawn = [];

        // The view of a cell is found and compiled once for each column, not once for each cell.
        $draw = array_map(fn (Column $column): Closure => $this->cellDrawer($column->view()), $columns);

        foreach ($rows as $position => $row) {
            $cells = [];

            foreach ($columns as $index => $column) {
                $cells[] = $draw[$index]($column->viewData(data_get($row, $column->name)));
            }

            $id = $row instanceof Model ? $row->id : ($row['id'] ?? $position);

            $drawn[] = new RowViewData(key: is_scalar($id) ? (string) $id : (string) $position, cells: $cells);
        }

        /** @var view-string $view */
        $view = 'trama::table.index';

        return $this->view->make($view, [
            'data' => new TableViewData(columns: $headers, rows: $drawn, emptyState: $emptyState),
        ]);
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
