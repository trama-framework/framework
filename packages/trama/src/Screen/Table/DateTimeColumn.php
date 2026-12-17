<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use DateTimeImmutable;
use Trama\Screen\Piece\TextPiece;
use Trama\Screen\Service\RelativeToNow;

/**
 * A column that shows the day of a date and its hour, as the language of the
 * application writes them, or with the letters the variable
 * TRAMA_DATETIME_FORMAT of the environment says. With relative(), each date
 * is written from now: "1 day ago". Its function, the second argument of
 * dateTime(), writes them another way and wins over all of them.
 */
final class DateTimeColumn extends ValueColumn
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

        $piece = $cell->dateTime($value);

        // Written now, as the cell is drawn: a relative date says what was true when the page was drawn.
        return ($this->isRelative ? $piece->relative() : $piece)->asText();
    }
}
