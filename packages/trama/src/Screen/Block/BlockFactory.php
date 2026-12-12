<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Trama\Data\Model;
use Trama\Data\Source;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\Value;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\PieceFactory;
use Trama\Screen\Table\Table;

/**
 * Builds the blocks of a page, and the pieces every place shares: a text, an
 * icon, an image, a badge, code, a line across. A page stacks what it holds;
 * newLine() has nothing to break there, and is refused. On a page, a text is
 * a paragraph, an icon is large and grey unless a colour is said, and an
 * image is large unless a size is said.
 */
final readonly class BlockFactory extends PieceFactory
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
     * the order they are drawn, laid out, when it wants, in grids and
     * sections: they hold values there, and no block. Which
     * record is said with record(). A display that loads apart is first
     * called with null, for its skeleton.
     *
     * @param  Closure(DisplayFactory, ?Model): list<Value|GridBlock|SectionBlock|Piece>  $values
     */
    public function display(Closure $values): DisplayBlock
    {
        return new DisplayBlock($values);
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
     * A grid: the blocks in columns, in the order written. ->columns(3, from:
     * Screen::Medium) says how many columns it has from a screen up; without it, as many equal columns as blocks from
     * Screen::Medium, and under it everything stacks. Each block says how many
     * columns it takes with ->span(), and where it begins with ->start().
     *
     * @param  list<Block|Value|Piece>  $blocks  blocks of a page
     */
    public function grid(array $blocks): GridBlock
    {
        return new GridBlock($blocks);
    }

    /**
     * A section: the blocks one under the other, in a box with a title. A
     * section has at least one block. Inside the function of a display it
     * groups values in a box the same way, and the display draws no frame
     * of its own: its sections are its cards.
     *
     * @param  list<Block|Value|Piece>  $blocks  blocks on a page, values inside a display
     */
    public function section(string $title, array $blocks): SectionBlock
    {
        return new SectionBlock($title, $blocks);
    }

    /**
     * A reference to one record: the source that finds it and its id. Writing
     * it calls nothing. A display reads it with ->record($reference), a table
     * takes it as the parent of its rows with ->parent($reference). Every
     * block that uses it loads with the others in one request when the first
     * is seen, and the record is read once for all; when the call fails,
     * each says so, and "Try again" on any asks again for all.
     *
     * @param  class-string<Source<covariant Model>>  $sourceClass
     */
    public function record(string $sourceClass, string $id): RecordReference
    {
        return new RecordReference($sourceClass, $id);
    }

    /**
     * Blocks one under the other, with no box around them, as one item of a
     * grid. In a grid that stretch()es, the stack is as tall as the tallest
     * of its row, and each block beside it as tall as the stack. Outside a
     * grid it adds nothing: a page already stacks its blocks.
     *
     * @param  list<Block|Value|Piece>  $blocks
     */
    public function stack(array $blocks): StackBlock
    {
        return new StackBlock($blocks);
    }
}
