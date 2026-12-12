<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Screen;
use Trama\Screen\Service\HasSpacing;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;

/**
 * A line across the place, between the pieces before it and the ones after
 * it. It has no space of its own around it, in a cell, a display or a page:
 * spacing() gives it the space above and under, as each place wants.
 */
final readonly class SeparatorPiece implements DrawnInAPlace, Piece
{
    use HasSpacing;
    use PlacedInAGrid;

    /** @var ByScreen<?Size> the space above and under, on every screen and from each screen written; null is none */
    public ByScreen $spacing;

    public function __construct(?Size $spacing = null)
    {
        $this->spacing = new ByScreen($spacing);
    }

    public function draw(): string
    {
        $spacing = StyleClasses::spacing($this->spacing);

        return '<hr class="trama-piece-separator'.($spacing === '' ? '' : ' '.$spacing).'">';
    }

    /** A line across stands in no box: in every place it is the width of its place. */
    public function drawIn(Place $place): string
    {
        return $this->draw();
    }
}
