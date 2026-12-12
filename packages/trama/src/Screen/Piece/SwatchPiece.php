<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Swatch;

/**
 * A small square of a colour, written in hexadecimal as an API writes it:
 * "d73a4a" or "#0e8a16". A colour not written so draws nothing.
 */
final readonly class SwatchPiece implements Labelled
{
    use DrawsItsLabel;
    use PlacedInAGrid;

    public function __construct(
        public ?string $color,
        public ?Label $label = null,
    ) {}

    public function drawn(): string
    {
        return Swatch::of($this->color)?->toHtml() ?? '';
    }
}
