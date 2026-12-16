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
    /**
     * A column that shows a text. It reads a text only: a number, a boolean,
     * a date or a reference is refused, each has the column of its type.
     * With a function, the cell shows the text it answers for the row.
     *
     * @param  ?Closure(never): ?string  $text  receives the row, of the type the source answers, and answers the text shown, or null for a missing one
     */
    public function text(string $name, ?Closure $text = null): TextColumn
    {
        return TextColumn::of($name, $text);
    }

    /**
     * A column that shows a number, as PHP writes it. With a function, the
     * cell shows the text it answers for the row, such as
     * number_format($order->total, 2); a number answered is refused, a
     * calculation being a computed property of the model.
     *
     * @param  ?Closure(never): ?string  $text  receives the row, of the type the source answers, and answers the text shown, or null for a missing one
     */
    public function number(string $name, ?Closure $text = null): NumberColumn
    {
        return NumberColumn::of($name, $text);
    }

    /**
     * A column that shows true or false, as the words "true" and "false".
     * With a function, the cell shows the text it answers for the row.
     *
     * @param  ?Closure(never): ?string  $text  receives the row, of the type the source answers, and answers the text shown, or null for a missing one
     */
    public function boolean(string $name, ?Closure $text = null): BooleanColumn
    {
        return BooleanColumn::of($name, $text);
    }

    /**
     * A column that shows the day of a date, as the language of the
     * application writes it, or as the variable TRAMA_DATE_FORMAT of the
     * environment says. With a function, the cell shows the text it answers
     * for the row, which wins over both.
     *
     * @param  ?Closure(never): ?string  $text  receives the row, of the type the source answers, and answers the text shown, or null for a missing one
     */
    public function date(string $name, ?Closure $text = null): DateColumn
    {
        return DateColumn::of($name, $text);
    }

    /**
     * A column that shows the day of a date and its hour, as the language of
     * the application writes them, or as the variable TRAMA_DATETIME_FORMAT
     * of the environment says. With a function, the cell shows the text it
     * answers for the row, which wins over both.
     *
     * @param  ?Closure(never): ?string  $text  receives the row, of the type the source answers, and answers the text shown, or null for a missing one
     */
    public function dateTime(string $name, ?Closure $text = null): DateTimeColumn
    {
        return DateTimeColumn::of($name, $text);
    }

    /**
     * A column that shows a reference to another record, by its label. With
     * a function, the cell shows the text it answers for the row.
     *
     * @param  ?Closure(never): ?string  $text  receives the row, of the type the source answers, and answers the text shown, or null for a missing one
     */
    public function ref(string $name, ?Closure $text = null): RefColumn
    {
        return RefColumn::of($name, $text);
    }

    /**
     * A column that shows the text of each row in a badge. It reads a text
     * only. Its second argument is not its text, as in the other columns,
     * but its colour, data of the row: the function receives the row and
     * answers its colour. With none, every row has the colour of color() of
     * the column, Default unless it says one: ->color(Color::Info). Another
     * text is a property of the model.
     *
     * @param  ?Closure(never): Color  $color  receives the row, of the type the source answers
     */
    public function badge(string $name, ?Closure $color = null): BadgeColumn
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
