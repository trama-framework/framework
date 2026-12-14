<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Avatar;
use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Service\HasShape;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\HasWidth;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Shape;
use Trama\Screen\Size;

/**
 * The picture of a person or of an organisation, always a square, cut to a
 * circle unless shape() says another shape. With no width() it is small, at
 * the size of the text it stands beside, and size() is a step of that
 * scale. With width(), written as CSS writes a length, it is that wide and
 * as tall, whatever size() says, also where the room is narrower; it has
 * no height and no proportion of its own. While the file of its picture
 * loads it is a skeleton in its shape, grey as the one of a block. With no
 * address, or a picture that does not load, the initials of the name take
 * its place, at the size of the avatar. It is decoration: a screen reader
 * reads the text beside it.
 */
final readonly class AvatarPiece implements Labelled
{
    use DrawsItsLabel;
    use HasShape;
    use HasSize;
    use HasWidth;
    use PlacedInAGrid;

    /** @var ByScreen<?Size> the size of the picture, on every screen and from each screen written */
    public ByScreen $size;

    /** @var ByScreen<?Shape> the shape it is cut to, on every screen and from each screen written; null is a circle */
    public ByScreen $shape;

    /** @var ByScreen<?string> its width as CSS writes it, on every screen and from each screen written; null is the one of the text beside it */
    public ByScreen $width;

    public function __construct(
        public ?string $url,
        public string $name,
        public ?Label $label = null,
    ) {
        /** @var ByScreen<?Size> $size */
        $size = new ByScreen(null);
        /** @var ByScreen<?Shape> $shape */
        $shape = new ByScreen(null);
        /** @var ByScreen<?string> $width */
        $width = new ByScreen(null);

        $this->size = $size;
        $this->shape = $shape;
        $this->width = $width;
    }

    public function drawn(): string
    {
        /** @var ByScreen<Shape> $shape */
        $shape = $this->shape->orElse(Shape::Circle);
        $avatar = Avatar::of($this->url, $shape, $this->name, $this->width)?->toHtml() ?? '';

        $classes = StyleClasses::size($this->size);

        return $classes === '' || $avatar === '' ? $avatar : '<span class="'.$classes.'">'.$avatar.'</span>';
    }
}
