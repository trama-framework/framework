<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Contracts\Support\Htmlable;
use Trama\Screen\Part\TitleViewData;

/**
 * What the view of a table receives.
 */
final readonly class TableViewData
{
    /**
     * @param  list<ColumnHeaderViewData>  $columns
     * @param  list<RowViewData>  $rows
     * @param  EmptyStateViewData  $emptyState  shown when there are no rows
     * @param  ?PaginationViewData  $pagination  null when the list is not cut in pages
     * @param  ?string  $addressPrefix  what comes before the names this table uses in the address of its page, or null when it keeps nothing there
     * @param  ?TableFiltersViewData  $filters  the row of filters above the table, or null for a table with none
     * @param  ?TitleViewData  $title  the title in the head of its frame, or null for none
     * @param  string  $verticalAlignment  where what the table holds stands in the height its frame has left, as the classes of each screen, the empty text at the top
     * @param  ?Htmlable  $modal  the modal of the action being asked, or null
     */
    public function __construct(
        public array $columns,
        public array $rows,
        public EmptyStateViewData $emptyState,
        public ?PaginationViewData $pagination = null,
        public ?string $addressPrefix = null,
        public ?TableFiltersViewData $filters = null,
        public string $verticalAlignment = '',
        public ?TitleViewData $title = null,
        public ?Htmlable $modal = null,
    ) {}
}
