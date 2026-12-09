<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

/**
 * Blocks side by side, one a column, in the order they are written. The
 * columns are equal unless widths() says the proportion of each. On a narrow
 * screen they stack, in the same order.
 */
final readonly class ColumnsBlock extends Block
{
    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  list<Block>  $blocks  one a column
     * @param  list<int|float>  $widths  the proportion of each column, or none for equal columns
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     */
    public function __construct(
        public array $blocks,
        public array $widths = [],
        public bool $comesWithPage = false,
    ) {}

    /**
     * The width of each column, as a proportion of the others, in the order
     * of the blocks: [2, 1] makes the first twice as wide as the second.
     * There is one proportion a block, and none is below 1.
     *
     * @param  list<int|float>  $widths
     */
    public function widths(array $widths): self
    {
        return new self($this->blocks, $widths, $this->comesWithPage);
    }

    public function withPage(): static
    {
        return new self($this->blocks, $this->widths, true);
    }
}
