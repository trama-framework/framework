<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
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
     * @param  list<array<string, mixed>>  $rows  each with an "id", which names the row
     * @param  string  $sortMethod  the method of the server that sorts, called with the name of a column
     */
    public function render(
        array $columns,
        array $rows,
        ?string $sortedBy,
        SortDirection $sortDirection,
        string $sortMethod,
        EmptyStateViewData $emptyState,
    ): View {
        $headers = [];

        foreach ($columns as $column) {
            $headers[] = new ColumnHeaderViewData(
                name: $column->name,
                label: $column->resolvedLabel(),
                sorted: $sortedBy === $column->name ? $sortDirection : null,
                sort: $column->isSortable() ? new ServerCall($sortMethod, $column->name) : null,
            );
        }

        $drawn = [];

        foreach ($rows as $position => $row) {
            $cells = [];

            foreach ($columns as $column) {
                /** @var view-string $cellView The analyser does not see the views of a package or of a project. */
                $cellView = $column->view();

                $cells[] = $this->view->make($cellView, ['data' => $column->viewData(data_get($row, $column->name))]);
            }

            $id = $row['id'] ?? $position;

            $drawn[] = new RowViewData(key: is_scalar($id) ? (string) $id : (string) $position, cells: $cells);
        }

        /** @var view-string $view */
        $view = 'trama::table.index';

        return $this->view->make($view, [
            'data' => new TableViewData(columns: $headers, rows: $drawn, emptyState: $emptyState),
        ]);
    }
}
