<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use DateTimeImmutable;
use Trama\Screen\Piece\TextPiece;

/**
 * A column that shows the day of a date and its hour, as the language of the
 * application writes them, or with the letters the variable
 * TRAMA_DATETIME_FORMAT of the environment says. Its function, the second
 * argument of dateTime(), writes them another way and wins over both.
 */
final class DateTimeColumn extends ValueColumn
{
    use WritesItsText;

    protected function reads(): string
    {
        return 'a date';
    }

    protected function pieceOf(mixed $value, CellFactory $cell): ?TextPiece
    {
        return $value === null || $value instanceof DateTimeImmutable ? $cell->dateTime($value) : null;
    }
}
