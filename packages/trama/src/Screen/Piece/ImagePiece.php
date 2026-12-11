<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Picture;
use Trama\Screen\Size;

/**
 * A picture at an address, at a height of the scale of the panel. The
 * alternative is read by a screen reader, and seen where the picture does
 * not load. With no address, nothing is drawn.
 */
final readonly class ImagePiece implements Piece
{
    public function __construct(
        public ?string $url,
        public string $alternative,
        public ?Size $size = null,
    ) {}

    /** The height of the picture, on the scale of the panel. By default the one of the place: small in a cell, large on a page. */
    public function size(Size $size): self
    {
        return new self($this->url, $this->alternative, $size);
    }

    public function draw(): string
    {
        return Picture::of($this->url, $this->size ?? Size::Small, $this->alternative)?->toHtml() ?? '';
    }
}
