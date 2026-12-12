<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Trama\Data\Model;
use Trama\Data\Source;
use Trama\Screen\Display\DisplayFactory;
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
     * A display: the pieces of one record, each with its label when it has
     * one. The function receives a factory of pieces and the record, and
     * returns the pieces in the order they are drawn, laid out, when it
     * wants, in grids, rows, stacks and sections: they hold pieces there, and
     * no block. Which
     * record is said with record(). A display that loads apart is first
     * called with null, for its skeleton.
     *
     * @param  Closure(DisplayFactory, ?Model): list<Piece>  $values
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
}
