<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

/** The pieces after it start on a new line. */
final readonly class NewLinePiece implements Piece
{
    public function draw(): string
    {
        return '<br>';
    }
}
