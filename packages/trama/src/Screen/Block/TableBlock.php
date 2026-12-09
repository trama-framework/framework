<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Table\Table;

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
     */
    public function __construct(
        public string $tableClass,
        public bool $comesWithPage = false,
    ) {}

    public function withPage(): static
    {
        return new self($this->tableClass, true);
    }
}
