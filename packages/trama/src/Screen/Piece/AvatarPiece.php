<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Avatar;
use Trama\Screen\Shape;

/**
 * The small picture of a person or of an organisation, at the size of the
 * text. With no address, or a picture that does not load, the initials of the
 * name take its place. It is decoration: a screen reader reads the text
 * beside it.
 */
final readonly class AvatarPiece implements Piece
{
    public function __construct(
        public ?string $url,
        public string $name,
        public Shape $shape = Shape::Circle,
    ) {}

    public function draw(): string
    {
        return Avatar::of($this->url, $this->shape, $this->name)?->toHtml() ?? '';
    }
}
