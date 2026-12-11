<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Table\Table;
use Trama\Screen\VerticalAlignment;

/**
 * A block that shows a table. It reads its own records and keeps its own
 * state, apart from the page and from the other blocks.
 */
final readonly class TableBlock extends Block
{
    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  class-string<Table>  $tableClass
     * @param  bool  $comesWithPage  whether it is ready with its page, and not loaded when it is seen
     * @param  VerticalAlignment  $verticalAlignment  where what it holds stands in the height it has left
     * @param  ?string  $title  the title in the head of its frame, or null for none
     */
    public function __construct(
        public string $tableClass,
        public bool $comesWithPage = false,
        public VerticalAlignment $verticalAlignment = VerticalAlignment::Top,
        public ?string $title = null,
    ) {}

    public function withPage(): static
    {
        return new self($this->tableClass, true, $this->verticalAlignment, $this->title);
    }

    /**
     * A title of the table, in the head of its own frame, above its filters
     * and its rows: no section around it is needed for a title. The table
     * class stays the same wherever it is placed; the page that places it
     * names it.
     */
    public function title(string $title): self
    {
        return new self($this->tableClass, $this->comesWithPage, $this->verticalAlignment, $title);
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
        return new self($this->tableClass, $this->comesWithPage, $alignment, $this->title);
    }
}
