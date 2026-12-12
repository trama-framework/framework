<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;
use Trama\Screen\Swatch;

/**
 * A small square of a colour, written in hexadecimal as an API writes it:
 * "d73a4a" or "#0e8a16". A colour not written so draws nothing.
 */
final readonly class SwatchPiece implements Labelled
{
    use DrawsItsLabel;
    use HasSize;
    use PlacedInAGrid;

    /** @var ByScreen<?Size> its size, on every screen and from each screen written; null is the one of the text around it */
    public ByScreen $size;

    public function __construct(
        public ?string $color,
        public ?Label $label = null,
    ) {
        /** @var ByScreen<?Size> $size */
        $size = new ByScreen(null);
        $this->size = $size;
    }

    public function drawn(): string
    {
        $swatch = Swatch::of($this->color)?->toHtml() ?? '';
        $size = StyleClasses::size($this->size);

        // It is at the size of the text: a size is the one of that text.
        return $size === '' || $swatch === '' ? $swatch : '<span class="'.$size.'">'.$swatch.'</span>';
    }
}
