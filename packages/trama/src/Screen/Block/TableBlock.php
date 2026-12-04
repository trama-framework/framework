<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Table\Table;

/**
 * A block that shows a table. It reads its own records and keeps its own
 * state, apart from the page and from the other blocks.
 */
final readonly class TableBlock
{
    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  class-string<Table>  $tableClass
     */
    public function __construct(public string $tableClass) {}
}
