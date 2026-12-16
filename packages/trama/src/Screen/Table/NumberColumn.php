<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Screen\Piece\TextPiece;

/**
 * A column that shows a number, as PHP writes it: 2409, 0.5. Its function,
 * the second argument of number(), writes it another way, as a text: with
 * its separators, its decimals, its currency.
 */
final class NumberColumn extends ValueColumn
{
    use WritesItsText;

    protected function reads(): string
    {
        return 'a number';
    }

    protected function pieceOf(mixed $value, CellFactory $cell): ?TextPiece
    {
        return $value === null || is_int($value) || is_float($value) ? $cell->number($value) : null;
    }
}
