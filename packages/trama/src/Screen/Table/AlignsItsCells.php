<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Closure;
use LogicException;
use Trama\Screen\VerticalAlignment;

/**
 * Where the content of each cell of a column stands in the height of its
 * row: for a text column and a raw column.
 */
trait AlignsItsCells
{
    private VerticalAlignment|Closure $verticalAlignment = VerticalAlignment::Top;

    /**
     * Where the content of each cell stands in the height of its row, which
     * is the height of its tallest cell: at the top, the default, in the
     * middle or at the bottom, as the vertical alignment of a column of
     * Filament. It holds for every row, unless it is a function, which
     * receives the row and answers its alignment. An avatar in the cell
     * follows it.
     *
     * @param  VerticalAlignment|Closure(never): VerticalAlignment  $alignment  a function receives the row, of the type the source answers
     */
    public function verticalAlignment(VerticalAlignment|Closure $alignment): static
    {
        $this->verticalAlignment = $alignment;

        return $this;
    }

    /**
     * Where the content of the cell of one row stands in the height of its
     * row.
     *
     * @internal Called by the renderer of a table.
     */
    final public function verticalAlignmentOf(mixed $row): VerticalAlignment
    {
        $alignment = $this->verticalAlignment instanceof Closure ? ($this->verticalAlignment)($row) : $this->verticalAlignment;

        if (! $alignment instanceof VerticalAlignment) {
            throw new LogicException("The column [{$this->name}] has a vertical alignment whose function answered something that is not a VerticalAlignment: a ".get_debug_type($alignment).'.');
        }

        return $alignment;
    }
}
