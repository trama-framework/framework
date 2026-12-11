<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Display\Value;
use Trama\Screen\Piece\Piece;

/**
 * Blocks side by side, one a column, in the order they are written. The
 * columns are equal unless widths() says the proportion of each. On a narrow
 * screen they stack, in the same order. Inside the function of a display
 * they hold values instead of blocks.
 */
final readonly class ColumnsBlock extends Block
{
    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  list<Block|Value|Piece>  $blocks  one a column: blocks on a page, values inside a display
     * @param  list<int|float>  $widths  the proportion of each column, or none for equal columns
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     * @param  bool  $stretches  whether each column takes the height of the tallest of its row
     */
    public function __construct(
        public array $blocks,
        public array $widths = [],
        public bool $comesWithPage = false,
        public bool $stretches = false,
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
        return new self($this->blocks, $widths, $this->comesWithPage, $this->stretches);
    }

    public function withPage(): static
    {
        return new self($this->blocks, $this->widths, true, $this->stretches);
    }

    /**
     * Each column takes the height of the tallest of its row. What grows is
     * what has a frame, a section, a table or a display; a value looks the
     * same. It is of these columns alone: the columns inside choose for
     * themselves. On a narrow screen, where the columns stack, it does
     * nothing. By default each column has the height of what it holds.
     */
    public function stretch(): self
    {
        return new self($this->blocks, $this->widths, $this->comesWithPage, true);
    }
}
