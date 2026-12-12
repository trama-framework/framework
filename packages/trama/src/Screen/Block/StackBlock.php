<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Display\Value;
use Trama\Screen\Piece\Piece;

/**
 * Blocks one under the other, with no box around them: what a column holds
 * when it holds more than one block. In a grid that stretch()es, the stack is
 * as tall as the tallest of its row, and each block beside it as tall as the
 * stack.
 */
final readonly class StackBlock extends Block
{
    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  list<Block|Value|Piece>  $blocks  blocks on a page, values inside a display
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     */
    public function __construct(
        public array $blocks,
        public bool $comesWithPage = false,
    ) {}

    public function withPage(): static
    {
        return clone ($this, ['comesWithPage' => true]);
    }
}
