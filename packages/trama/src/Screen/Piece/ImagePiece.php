<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Picture;
use Trama\Screen\Screen;
use Trama\Screen\Size;

/**
 * A picture at an address, at a height of the scale of the panel. The
 * alternative is read by a screen reader, and seen where the picture does
 * not load. With no address, nothing is drawn.
 */
final readonly class ImagePiece implements Piece
{
    use PlacedInAGrid;

    /** @var ByScreen<?Size> the height of the picture, on every screen and from each screen written; null is the one of the place */
    public ByScreen $size;

    public function __construct(
        public ?string $url,
        public string $alternative,
        ?Size $size = null,
    ) {
        $this->size = new ByScreen($size);
    }

    /**
     * The height of the picture, on the scale of the panel, from that screen
     * up, or on every screen with no screen; written several times, the
     * widest screen that applies wins. By default the one of the place:
     * small in a cell, large on a page.
     */
    public function size(Size $size, ?Screen $from = null): self
    {
        return clone ($this, ['size' => $this->size->at($size, $from)]);
    }

    /**
     * The picture, at the height of the place unless a size was said, and
     * at the height said from each screen.
     *
     * @internal
     */
    public function drawAt(Size $placeSize): string
    {
        $screens = new ByScreen(null, $this->size->screens)->classes(static fn (?Size $size): string => $size === null ? '' : 'trama-picture-'.$size->key());

        return Picture::of($this->url, $this->size->base ?? $placeSize, $this->alternative)?->toHtml($screens) ?? '';
    }

    public function draw(): string
    {
        return $this->drawAt(Size::Small);
    }
}
