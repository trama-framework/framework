<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\ByScreen;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\Table\Table;
use Trama\Screen\VerticalAlignment;

/**
 * A block that shows a table. It reads its own records and keeps its own
 * state, apart from the page and from the other blocks.
 */
final readonly class TableBlock extends Block
{
    use AlignsInHeight;

    /** @var ByScreen<VerticalAlignment> where what it holds stands in the height it has left */
    public ByScreen $verticalAlignment;

    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  class-string<Table>  $tableClass
     * @param  bool  $comesWithPage  whether it is ready with its page, and not loaded when it is seen
     * @param  ?string  $title  the title in the head of its frame, or null for none
     * @param  ?RecordReference  $parent  the record its rows are of, read once with every block of its reference
     */
    public function __construct(
        public string $tableClass,
        public bool $comesWithPage = false,
        public ?string $title = null,
        public ?RecordReference $parent = null,
    ) {
        /** @var ByScreen<VerticalAlignment> $alignment */
        $alignment = new ByScreen(VerticalAlignment::Top);
        $this->verticalAlignment = $alignment;
    }

    public function withPage(): static
    {
        return clone ($this, ['comesWithPage' => true]);
    }

    /**
     * A title of the table, in the head of its own frame, above its filters
     * and its rows: no section around it is needed for a title. The table
     * class stays the same wherever it is placed; the page that places it
     * names it.
     */
    public function title(string $title): self
    {
        return clone ($this, ['title' => $title]);
    }

    /**
     * The record the rows are of: the parent of the criteria its source is
     * asked with, read by path() as $context->parentModel. It is read once for
     * every block that uses the same reference, and they load together.
     */
    public function parent(RecordReference $reference): self
    {
        return clone ($this, ['parent' => $reference]);
    }
}
