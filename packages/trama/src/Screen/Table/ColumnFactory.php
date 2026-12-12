<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Closure;
use Trama\Screen\Color;

/**
 * Builds the columns of a table.
 */
final readonly class ColumnFactory
{
    /** A column that shows a value as text. */
    public function text(string $name): TextColumn
    {
        return new TextColumn($name);
    }

    /**
     * A column that shows the text of each row in a badge of this colour. A
     * function receives the row and answers its colour.
     *
     * @param  Color|Closure(never): Color  $color  a function receives the row, of the type the source answers
     */
    public function badge(string $name, Color|Closure $color = Color::Default): BadgeColumn
    {
        return BadgeColumn::of($name, $color);
    }

    /**
     * A column whose cell is built from Trama pieces. The name is the field
     * of the column: it gives the label, and is what sortable() sorts by. The
     * function receives the pieces of the cell and the row, and answers the
     * pieces, in the order they are drawn; an empty array draws a short dash.
     *
     * @param  Closure(CellFactory, never): array<mixed>  $pieces  receives the pieces of the cell and the row, of the type the source answers
     */
    public function raw(string $name, Closure $pieces): RawColumn
    {
        return RawColumn::of($name, $pieces);
    }
}
