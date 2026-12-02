<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Data\SortDirection;

/**
 * The header of one column, as the view of a table receives it.
 */
final readonly class ColumnHeaderViewData
{
    /**
     * @param  ?SortDirection  $sorted  the direction, when the table is sorted by this column
     * @param  ?ServerCall  $sort  what sorts by this column, or null when the column is not sortable
     */
    public function __construct(
        public string $name,
        public string $label,
        public ?SortDirection $sorted,
        public ?ServerCall $sort,
    ) {}
}
