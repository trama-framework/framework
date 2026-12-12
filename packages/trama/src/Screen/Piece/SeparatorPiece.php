<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Screen;
use Trama\Screen\Size;

/**
 * A line across the place, between the pieces before it and the ones after
 * it. It has no space of its own around it, in a cell, a display or a page:
 * spacing() gives it the space above and under, as each place wants.
 */
final readonly class SeparatorPiece implements Piece
{
    use PlacedInAGrid;

    /** @var ByScreen<?Size> the space above and under, on every screen and from each screen written; null is none */
    public ByScreen $spacing;

    public function __construct(?Size $spacing = null)
    {
        $this->spacing = new ByScreen($spacing);
    }

    /**
     * The space above the line and under it, on the scale of the panel, from
     * that screen up, or on every screen with no screen; written several
     * times, the widest screen that applies wins. By default none.
     */
    public function spacing(Size $spacing, ?Screen $from = null): self
    {
        return clone ($this, ['spacing' => $this->spacing->at($spacing, $from)]);
    }

    public function draw(): string
    {
        $spacing = $this->spacing->classes(static fn (?Size $size, bool $atAScreen): string => $size === null ? ($atAScreen ? 'trama-separator-space-none' : '') : 'trama-separator-space-'.$size->key());

        return '<hr class="trama-piece-separator'.($spacing === '' ? '' : ' '.$spacing).'">';
    }
}
