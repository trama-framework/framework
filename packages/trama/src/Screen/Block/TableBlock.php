<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\ByScreen;
use Trama\Screen\Part\HasTitle;
use Trama\Screen\Part\Title;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\Table\Table;
use Trama\Screen\VerticalAlignment;
use UnitEnum;

/**
 * A block that shows a table. It reads its own records and keeps its own
 * state, apart from the page and from the other blocks.
 */
final readonly class TableBlock extends Block
{
    use AlignsInHeight;
    use ComesWithPage;
    use HasTitle;
    use Named;

    /** @var ByScreen<VerticalAlignment> where what it holds stands in the height it has left */
    public ByScreen $verticalAlignment;

    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  class-string<Table>  $tableClass
     * @param  bool  $comesWithPage  whether it is ready with its page, and not loaded when it is seen
     * @param  ?Title  $title  the title in the head of its frame, or null for none
     * @param  ?RecordReference  $parent  the record its rows are of, read once with every block of its reference
     * @param  ?UnitEnum  $name  its name on its page, or null for none
     */
    public function __construct(
        public string $tableClass,
        public bool $comesWithPage = false,
        public ?Title $title = null,
        public ?RecordReference $parent = null,
        public ?UnitEnum $name = null,
    ) {
        /** @var ByScreen<VerticalAlignment> $alignment */
        $alignment = new ByScreen(VerticalAlignment::Top);
        $this->verticalAlignment = $alignment;
    }

    /**
     * The record the rows are of: the parent of the context its source is
     * asked with, read as $context->parentModel. It is read once for
     * every block that uses the same reference, and they load together.
     */
    public function parent(RecordReference $reference): self
    {
        return clone ($this, ['parent' => $reference]);
    }
}
