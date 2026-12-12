<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\Icon\IconSet;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\IconPart;
use Trama\Screen\Part\IconStyle;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;

/**
 * An icon, at the size of the text. It is decoration, unless it has a label:
 * a label that is hidden, label('Done', fn (LabelStyle $label) => $label->hide()),
 * is what a screen reader reads in its place.
 */
final readonly class IconPiece implements DrawnInAPlace, Labelled
{
    use DrawsItsLabel;
    use HasColor;
    use HasSize;
    use PlacedInAGrid;

    /** @var ByScreen<?Color> its colour, on every screen and from each screen written; null is the one of what holds it */
    public ByScreen $color;

    /** @var ByScreen<?Size> its size, on every screen and from each screen written; null is the one of its place */
    public ByScreen $size;

    public function __construct(
        public IconSet $icon,
        public ?Label $label = null,
    ) {
        /** @var ByScreen<?Color> $color */
        $color = new ByScreen(null);
        /** @var ByScreen<?Size> $size */
        $size = new ByScreen(null);
        $this->color = $color;
        $this->size = $size;
    }

    /**
     * The icon, at the size of its place unless it says its own, in its
     * colour or in the one of what holds it.
     *
     * @internal
     */
    public function drawAt(Size $placeSize, string $class = 'trama-piece-glyph'): string
    {
        return new IconPart($this->icon, new IconStyle($this->color, $this->size))->html($placeSize, $class);
    }

    public function drawn(): string
    {
        return $this->drawAt(Size::Small);
    }

    /** On a page, an icon is large, and grey unless a colour is said. */
    public function drawIn(Place $place): ?string
    {
        return $place === Place::Page ? '<div class="trama-piece-icon '.StyleClasses::color($this->color->orElse(Color::Muted)).'">'.new IconPart($this->icon, new IconStyle(size: $this->size))->html(Size::Large).'</div>' : null;
    }
}
