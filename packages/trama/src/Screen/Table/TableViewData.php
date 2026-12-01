<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * What the view of a table receives.
 */
final readonly class TableViewData
{
    /**
     * @param  list<ColumnHeaderViewData>  $columns
     * @param  list<RowViewData>  $rows
     * @param  EmptyStateViewData  $emptyState  shown when there are no rows
     */
    public function __construct(
        public array $columns,
        public array $rows,
        public EmptyStateViewData $emptyState,
    ) {}
}
