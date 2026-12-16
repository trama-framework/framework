<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Screen\Piece\TextPiece;

/**
 * A column that shows a text. It reads a text only: a number, a boolean, a
 * date or a reference has the column of its type. Its function, the second
 * argument of text(), writes another text from the row: a cut, a join of two
 * properties, a translation. For a cell built from other pieces, an icon, an
 * avatar, a picture, the column is raw().
 */
final class TextColumn extends ValueColumn
{
    use WritesItsText;

    protected function reads(): string
    {
        return 'a text';
    }

    protected function pieceOf(mixed $value, CellFactory $cell): ?TextPiece
    {
        return $value === null || is_string($value) ? $cell->text($value) : null;
    }
}
