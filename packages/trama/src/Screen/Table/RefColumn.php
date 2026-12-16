<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Data\Ref;
use Trama\Screen\Piece\TextPiece;

/**
 * A column that shows a reference to another record, by its label. Its
 * function, the second argument of ref(), writes another text from the row.
 */
final class RefColumn extends ValueColumn
{
    use WritesItsText;

    protected function reads(): string
    {
        return 'a reference';
    }

    protected function pieceOf(mixed $value, CellFactory $cell): ?TextPiece
    {
        return $value === null || $value instanceof Ref ? $cell->ref($value) : null;
    }
}
