<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Contracts\Support\Htmlable;
use Trama\Data\SortDirection;

/**
 * The header of one column, as the view of a table receives it.
 */
final readonly class ColumnHeaderViewData
{
    /**
     * @param  Htmlable  $label  its icon and its text, escaped; hidden, read by a screen reader alone
     * @param  string  $classes  the classes of its label: its size, colour, weight and alignment
     * @param  ?SortDirection  $sorted  the direction, when the table is sorted by this column
     * @param  ?ServerCall  $sort  what sorts by this column, or null when the column is not sortable
     */
    public function __construct(
        public string $name,
        public Htmlable $label,
        public string $classes,
        public ?SortDirection $sorted,
        public ?ServerCall $sort,
    ) {}
}
