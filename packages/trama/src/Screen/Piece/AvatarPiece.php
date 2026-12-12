<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Avatar;
use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Screen;
use Trama\Screen\Shape;
use Trama\Screen\Size;

/**
 * The small picture of a person or of an organisation, at the size of the
 * text. With no address, or a picture that does not load, the initials of the
 * name take its place. It is decoration: a screen reader reads the text
 * beside it.
 */
final readonly class AvatarPiece implements Piece
{
    use PlacedInAGrid;

    /** @var ByScreen<?Size> the size of the picture, on every screen and from each screen written */
    public ByScreen $size;

    public function __construct(
        public ?string $url,
        public string $name,
        public Shape $shape = Shape::Circle,
        ?Size $size = null,
    ) {
        $this->size = new ByScreen($size);
    }

    /**
     * How large the picture is, on the scale of the text of the panel, from
     * that screen up, or on every screen with no screen; written several
     * times, the widest screen that applies wins. By default the size of the
     * text beside it.
     */
    public function size(Size $size, ?Screen $from = null): self
    {
        return clone ($this, ['size' => $this->size->at($size, $from)]);
    }

    public function draw(): string
    {
        $avatar = Avatar::of($this->url, $this->shape, $this->name)?->toHtml() ?? '';

        $classes = $this->size->classes(static fn (?Size $size): string => $size === null ? '' : 'trama-display-size-'.$size->key());

        return $classes === '' || $avatar === '' ? $avatar : '<span class="'.$classes.'">'.$avatar.'</span>';
    }
}
