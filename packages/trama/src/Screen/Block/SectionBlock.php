<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

/**
 * Blocks grouped in a box with a title, one under the other.
 */
final readonly class SectionBlock extends Block
{
    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  list<Block>  $blocks  at least one
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     * @param  bool  $isFlush  whether its blocks fill its body from edge to edge
     */
    public function __construct(
        public string $title,
        public array $blocks,
        public bool $comesWithPage = false,
        public bool $isFlush = false,
    ) {}

    /**
     * The blocks fill the body of the section from edge to edge: no padding
     * around them, and no frame and no corners of their own. With more than
     * one block, a line parts them. For blocks that have a frame of their
     * own, a table and a display.
     */
    public function flush(): self
    {
        return new self($this->title, $this->blocks, $this->comesWithPage, true);
    }

    public function withPage(): static
    {
        return new self($this->title, $this->blocks, true, $this->isFlush);
    }
}
