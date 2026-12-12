<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\ByScreen;
use Trama\Screen\Display\Value;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\VerticalAlignment;

/**
 * Blocks grouped in a box with a title, one under the other. Inside the
 * function of a display it groups values instead of blocks.
 */
final readonly class SectionBlock extends Block
{
    use AlignsInHeight;

    /** @var ByScreen<VerticalAlignment> where what it holds stands in the height it has left */
    public ByScreen $verticalAlignment;

    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  list<Block|Value|Piece>  $blocks  at least one: blocks on a page, values inside a display
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     * @param  bool  $isFlush  whether its blocks fill its body from edge to edge
     */
    public function __construct(
        public string $title,
        public array $blocks,
        public bool $comesWithPage = false,
        public bool $isFlush = false,
    ) {
        /** @var ByScreen<VerticalAlignment> $alignment */
        $alignment = new ByScreen(VerticalAlignment::Top);
        $this->verticalAlignment = $alignment;
    }

    /**
     * The blocks fill the body of the section from edge to edge: no padding
     * around them, and no frame and no corners of their own. With more than
     * one block, a line parts them. For blocks that have a frame of their
     * own, a table and a display. Inside a display, where a section holds
     * values and they have no frame, it is refused.
     */
    public function flush(): self
    {
        return clone ($this, ['isFlush' => true]);
    }

    public function withPage(): static
    {
        return clone ($this, ['comesWithPage' => true]);
    }
}
