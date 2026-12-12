<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

/**
 * One block of a page: a table, a display, or an organiser that places other
 * blocks (columns, a section). This class is abstract: each kind of block is
 * one class below it, built with the block factory.
 */
abstract readonly class Block
{
    use PlacedInAGrid;

    /**
     * The same block, ready with its page, in the answer of the page. Every
     * other block appears with its skeleton and loads when it enters the
     * visible area, in a request of its own. For a page that must be whole at
     * once. On an organiser, everything inside comes with the page.
     */
    abstract public function withPage(): static;
}
