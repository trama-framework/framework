<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Table\Table;

/**
 * Builds the blocks of a page.
 */
final readonly class BlockFactory
{
    /**
     * A table: the list of records a Table class describes.
     *
     * @param  class-string<Table>  $tableClass
     */
    public function table(string $tableClass): TableBlock
    {
        return new TableBlock($tableClass);
    }
}
