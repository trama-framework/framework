<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Trama\Data\Model;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayValue;
use Trama\Screen\Icon\IconSet;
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
     * the order they are drawn, laid out, when it wants, in columns and
     * sections of this factory: they hold values there, and no block. Which
     * record is said with record(). A display that loads apart is first
     * called with null, for its skeleton.
     *
     * @param  Closure(DisplayFactory, ?Model): list<DisplayValue|ColumnsBlock|SectionBlock>  $values
     */
    public function display(Closure $values): DisplayBlock
    {
        return new DisplayBlock($values);
    }

    /**
     * A paragraph of text, written by the project, drawn with the page.
     */
    public function text(string $text): TextBlock
    {
        return new TextBlock($text);
    }

    /**
     * An icon, alone and large, drawn with the page: decoration, unless
     * label() gives it words for a screen reader.
     */
    public function icon(IconSet $icon): IconBlock
    {
        return new IconBlock($icon);
    }

    /**
     * An image at an address the project gives, drawn with the page. The
     * alternative is what a screen reader reads, and what is seen where it
     * does not load.
     */
    public function image(string $url, string $alternative): ImageBlock
    {
        return new ImageBlock($url, $alternative);
    }

    /**
     * A list of texts, drawn with the page: with bullets, or numbered with
     * ordered() when the order matters, as steps. It has at least one item.
     *
     * @param  list<string>  $items
     */
    public function list(array $items): ListBlock
    {
        return new ListBlock($items);
    }

    /**
     * Columns: the blocks side by side, one a column, in the order written.
     * They are equal unless widths() says otherwise, and on a narrow screen
     * they stack in the same order. Inside the function of a display they
     * place values the same way.
     *
     * @param  list<Block|DisplayValue>  $blocks  blocks on a page, values inside a display
     */
    public function columns(array $blocks): ColumnsBlock
    {
        return new ColumnsBlock($blocks);
    }

    /**
     * A section: the blocks one under the other, in a box with a title. A
     * section has at least one block. Inside the function of a display it
     * groups values in a box the same way, and the display draws no frame
     * of its own: its sections are its cards.
     *
     * @param  list<Block|DisplayValue>  $blocks  blocks on a page, values inside a display
     */
    public function section(string $title, array $blocks): SectionBlock
    {
        return new SectionBlock($title, $blocks);
    }
}
