<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Badge;
use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\Color;

/** A text in a small rounded label, on a background of its colour, cut with an ellipsis where the place is narrower. */
final readonly class BadgePiece implements Piece
{
    use PlacedInAGrid;

    public function __construct(
        public string $text,
        public Color $color = Color::Default,
    ) {}

    public function draw(): string
    {
        // A name longer than the place is cut with an ellipsis: the whole name is in its title.
        return '<span class="'.Badge::classOf($this->color).' trama-piece-badge" title="'.e($this->text).'">'.e($this->text).'</span>';
    }
}
