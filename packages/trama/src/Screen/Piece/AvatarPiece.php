<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Avatar;
use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Screen;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Shape;
use Trama\Screen\Size;

/**
 * The small picture of a person or of an organisation, at the size of the
 * text. With no address, or a picture that does not load, the initials of the
 * name take its place. It is decoration: a screen reader reads the text
 * beside it.
 */
final readonly class AvatarPiece implements Labelled
{
    use DrawsItsLabel;
    use HasSize;
    use PlacedInAGrid;

    /** @var ByScreen<?Size> the size of the picture, on every screen and from each screen written */
    public ByScreen $size;

    public function __construct(
        public ?string $url,
        public string $name,
        public Shape $shape = Shape::Circle,
        ?Size $size = null,
        public ?Label $label = null,
    ) {
        $this->size = new ByScreen($size);
    }

    public function drawn(): string
    {
        $avatar = Avatar::of($this->url, $this->shape, $this->name)?->toHtml() ?? '';

        $classes = StyleClasses::size($this->size);

        return $classes === '' || $avatar === '' ? $avatar : '<span class="'.$classes.'">'.$avatar.'</span>';
    }
}
