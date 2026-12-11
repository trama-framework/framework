<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Color;
use Trama\Screen\Icon\IconSet;

/**
 * An icon on a page, alone, large: a sign of what a part of the page is
 * about. It is decoration, unless it is given a label, which a screen reader
 * reads.
 */
final readonly class IconBlock extends PieceBlock
{
    /**
     * @internal A project builds a piece with the block factory.
     */
    public function __construct(
        public IconSet $icon,
        public Color $color = Color::Muted,
        public ?string $label = null,
    ) {}

    /** What the colour of the icon means; the theme gives the shade. The default is Color::Muted. */
    public function color(Color $color): self
    {
        return new self($this->icon, $color, $this->label);
    }

    /** What a screen reader reads of the icon. Without it, the icon is decoration and is not read. */
    public function label(string $label): self
    {
        return new self($this->icon, $this->color, $label);
    }
}
