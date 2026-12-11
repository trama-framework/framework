<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

/** A line across the place, between the pieces before it and the ones after it. */
final readonly class SeparatorPiece implements Piece
{
    public function draw(): string
    {
        return '<hr class="trama-piece-separator">';
    }
}
