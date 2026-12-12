<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;

/** The pieces after it start on a new line. */
final readonly class NewLinePiece implements Piece
{
    use PlacedInAGrid;

    public function draw(): string
    {
        return '<br>';
    }
}
