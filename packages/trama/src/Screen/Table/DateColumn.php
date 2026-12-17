<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use DateTimeImmutable;
use Trama\Screen\Piece\TextPiece;
use Trama\Screen\Service\RelativeToNow;

/**
 * A column that shows the day of a date, as the language of the application
 * writes it, or with the letters the variable TRAMA_DATE_FORMAT of the
 * environment says. Over a date with an hour, it shows its day. With
 * relative(), each day is written from today: "yesterday", "3 days ago".
 * Its function, the second argument of date(), writes it another way and
 * wins over all of them.
 */
final class DateColumn extends ValueColumn
{
    use RelativeToNow;
    use WritesItsText;

    /** Whether each date is written relative to now. */
    private bool $isRelative = false;

    protected function reads(): string
    {
        return 'a date';
    }

    protected function pieceOf(mixed $value, CellFactory $cell): ?TextPiece
    {
        if ($value !== null && ! $value instanceof DateTimeImmutable) {
            return null;
        }

        $piece = $cell->date($value);

        // Written now, as the cell is drawn: a relative date says what was true when the page was drawn.
        return ($this->isRelative ? $piece->relative() : $piece)->asText();
    }
}
