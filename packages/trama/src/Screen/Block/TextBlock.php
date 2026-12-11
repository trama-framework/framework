<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Color;

/**
 * A paragraph of text on a page, written by the project: what a page says
 * of itself, a note, an instruction. It is escaped as any text.
 */
final readonly class TextBlock extends PieceBlock
{
    /**
     * @internal A project builds a piece with the block factory.
     */
    public function __construct(
        public string $text,
        public Color $color = Color::Default,
    ) {}

    /** What the colour of the text means; the theme gives the shade. The default is Color::Default. */
    public function color(Color $color): self
    {
        return new self($this->text, $color);
    }
}
