<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Screen\Piece\TextPiece;

/**
 * A column that shows true or false, as the words "true" and "false". Its
 * function, the second argument of boolean(), writes other words; an icon or
 * a switch in its place is a raw() column.
 */
final class BooleanColumn extends ValueColumn
{
    use WritesItsText;

    protected function reads(): string
    {
        return 'a boolean';
    }

    protected function pieceOf(mixed $value, CellFactory $cell): ?TextPiece
    {
        return $value === null || is_bool($value) ? $cell->boolean($value) : null;
    }
}
