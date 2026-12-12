<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\Color;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSet;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\StyleClasses;

/**
 * An icon, at the size of the text. It is decoration, unless it has a label:
 * a label that is hidden, label('Done', fn (LabelStyle $label) => $label->hide()),
 * is what a screen reader reads in its place.
 */
final readonly class IconPiece implements Labelled
{
    use DrawsItsLabel;
    use HasColor;
    use PlacedInAGrid;

    public function __construct(
        public IconSet $icon,
        public ?Color $color = null,
        public ?Label $label = null,
    ) {}

    public function drawn(): string
    {
        $icon = new IconRenderer()->render($this->icon, IconSize::Small, 'trama-piece-glyph')->toHtml();

        // The icon takes the colour of what holds it: of the place, or of the colour given.
        return $this->color === null ? $icon : '<span class="'.StyleClasses::color($this->color).'">'.$icon.'</span>';
    }
}
