<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use DateTimeImmutable;
use Trama\Screen\Piece\TextPiece;

/**
 * A column that shows the day of a date, as the language of the application
 * writes it, or with the letters the variable TRAMA_DATE_FORMAT of the
 * environment says. Over a date with an hour, it shows its day. Its
 * function, the second argument of date(), writes it another way and wins
 * over both.
 */
final class DateColumn extends ValueColumn
{
    use WritesItsText;

    protected function reads(): string
    {
        return 'a date';
    }

    protected function pieceOf(mixed $value, CellFactory $cell): ?TextPiece
    {
        return $value === null || $value instanceof DateTimeImmutable ? $cell->date($value) : null;
    }
}
