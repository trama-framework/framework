<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Trama\Data\Model;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayValue;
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

    /**
     * A display: the values of one record, each with its label. The function
     * receives a factory of values and the record, and returns the values in
     * the order they are drawn. Which record is said with record(). A
     * display that loads apart is first called with null, for its skeleton.
     *
     * @param  Closure(DisplayFactory, ?Model): list<DisplayValue>  $values
     */
    public function display(Closure $values): DisplayBlock
    {
        return new DisplayBlock($values);
    }

    /**
     * Columns: the blocks side by side, one a column, in the order written.
     * They are equal unless widths() says otherwise, and on a narrow screen
     * they stack in the same order.
     *
     * @param  list<Block>  $blocks
     */
    public function columns(array $blocks): ColumnsBlock
    {
        return new ColumnsBlock($blocks);
    }

    /**
     * A section: the blocks one under the other, in a box with a title. A
     * section has at least one block.
     *
     * @param  list<Block>  $blocks
     */
    public function section(string $title, array $blocks): SectionBlock
    {
        return new SectionBlock($title, $blocks);
    }
}
