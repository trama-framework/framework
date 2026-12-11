<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Display\Value;
use Trama\Screen\Piece\Piece;
use Trama\Screen\VerticalAlignment;

/**
 * Blocks grouped in a box with a title, one under the other. Inside the
 * function of a display it groups values instead of blocks.
 */
final readonly class SectionBlock extends Block
{
    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  list<Block|Value|Piece>  $blocks  at least one: blocks on a page, values inside a display
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     * @param  bool  $isFlush  whether its blocks fill its body from edge to edge
     * @param  VerticalAlignment  $verticalAlignment  where what it holds stands in the height it has left
     */
    public function __construct(
        public string $title,
        public array $blocks,
        public bool $comesWithPage = false,
        public bool $isFlush = false,
        public VerticalAlignment $verticalAlignment = VerticalAlignment::Top,
    ) {}

    /**
     * The blocks fill the body of the section from edge to edge: no padding
     * around them, and no frame and no corners of their own. With more than
     * one block, a line parts them. For blocks that have a frame of their
     * own, a table and a display. Inside a display, where a section holds
     * values and they have no frame, it is refused.
     */
    public function flush(): self
    {
        return new self($this->title, $this->blocks, $this->comesWithPage, true, $this->verticalAlignment);
    }

    public function withPage(): static
    {
        return new self($this->title, $this->blocks, true, $this->isFlush, $this->verticalAlignment);
    }

    /**
     * Where what it holds stands in the height it has left, when it is
     * taller than what it holds, as in columns that stretch(): at the top,
     * the default, in the middle or at the bottom. With no room left it shows
     * no difference, and it is not refused: the same container may stretch on
     * a wide screen and stack on a phone. An avatar inside follows it.
     */
    public function verticalAlignment(VerticalAlignment $alignment): self
    {
        return new self($this->title, $this->blocks, $this->comesWithPage, $this->isFlush, $alignment);
    }
}
