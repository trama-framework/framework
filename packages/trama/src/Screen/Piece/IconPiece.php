<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\Color;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSet;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Tint;

/**
 * An icon, at the size of the text. It is decoration, unless it has a label,
 * which a screen reader reads in its place.
 */
final readonly class IconPiece implements Piece
{
    use PlacedInAGrid;

    public function __construct(
        public IconSet $icon,
        public ?Color $color = null,
        public ?string $label = null,
    ) {}

    /** What the colour of the icon means; the theme gives the shade. By default the colour of the place. */
    public function color(Color $color): self
    {
        return clone ($this, ['color' => $color]);
    }

    /** What the icon says, for a screen reader. */
    public function label(string $label): self
    {
        return clone ($this, ['label' => $label]);
    }

    public function draw(): string
    {
        $icon = new IconRenderer()->render($this->icon, IconSize::Small, 'trama-piece-glyph')->toHtml()
            .($this->label === null ? '' : '<span class="fi-sr-only">'.e($this->label).'</span>');

        // The icon takes the colour of what holds it: of the place, or of the colour given.
        return $this->color === null ? $icon : '<span class="'.Tint::classOf($this->color).'">'.$icon.'</span>';
    }
}
