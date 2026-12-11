<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Size;

/**
 * An image on a page: a picture, a diagram, a logo, at an address the project
 * gives, at a height of the scale of the panel, never wider than its room. Its
 * alternative is what a screen reader reads, and what is seen where it does
 * not load.
 */
final readonly class ImageBlock extends PieceBlock
{
    /**
     * @internal A project builds a piece with the block factory.
     */
    public function __construct(
        public string $url,
        public string $alternative,
        public Size $size = Size::Large,
    ) {}

    /** How tall the image is drawn, on the scale of the panel. The default is Size::Large. */
    public function size(Size $size): self
    {
        return new self($this->url, $this->alternative, $size);
    }
}
