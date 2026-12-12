<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\Color;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSet;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\StyleClasses;

/**
 * An icon, at the size of the text. It is decoration, unless it has a label,
 * which a screen reader reads in its place.
 */
final readonly class IconPiece implements Piece
{
    use HasColor;
    use PlacedInAGrid;

    public function __construct(
        public IconSet $icon,
        public ?Color $color = null,
        public ?string $label = null,
    ) {}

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
        return $this->color === null ? $icon : '<span class="'.StyleClasses::color($this->color).'">'.$icon.'</span>';
    }
}
