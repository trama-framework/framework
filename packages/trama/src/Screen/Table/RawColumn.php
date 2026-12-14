<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Closure;
use Illuminate\Support\HtmlString;
use LogicException;
use Trama\Answered;
use Trama\Screen\Block\GridBlock;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\Place;
use Trama\Screen\Piece\Places;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Service\Wraps;

/**
 * A column whose cell is built from Trama pieces: a text, a badge, an icon,
 * a line break, one after the other. The cell holds pieces only, never a
 * text or HTML of its own: each piece escapes what it shows.
 *
 * Its name is the field of the column: it gives the label, and is what
 * sortable() sorts by.
 *
 * @extends Column<RawCellViewData>
 */
final class RawColumn extends Column
{
    use AlignsItsCells;
    use Wraps;

    /** Receives the pieces of the cell and the row; typed for the project in ColumnFactory::raw(). */
    private Closure $pieces;

    /**
     * A raw column of this name, its cell built by the function.
     *
     * @internal Built by ColumnFactory::raw().
     *
     * @param  Closure(CellFactory, never): array<mixed>  $pieces
     */
    public static function of(string $name, Closure $pieces): self
    {
        $column = new self($name);
        $column->pieces = $pieces;

        return $column;
    }

    /**
     * The cell of one row: its pieces, drawn in the order written.
     *
     * @internal Called by the renderer of a table.
     */
    public function cellOf(mixed $row): RawCellViewData
    {
        $pieces = ($this->pieces)(new CellFactory, $row);

        if (! is_array($pieces)) {
            throw Answered::refusal("The column [{$this->name}] has a function that", 'a list of pieces', $pieces, 'It answers an array of pieces, such as [$cell->text(...), $cell->badge(...)].');
        }

        $html = '';

        foreach ($pieces as $position => $piece) {
            if ($piece instanceof GridBlock) {
                throw GridBlock::notOfACell();
            }

            if (! $piece instanceof Piece) {
                throw new LogicException("The column [{$this->name}] has, at position {$position} of its cell, ".Answered::describe($piece).', which is not a piece. A cell holds pieces only, and never HTML: write $cell->text(...) for a text.');
            }

            $html .= Places::draw($piece, Place::Cell);
        }

        return new RawCellViewData($pieces === [] ? null : new HtmlString($html), StyleClasses::wrap($this->wraps));
    }

    public function view(): string
    {
        return 'trama::table.columns.raw';
    }

    /** A raw column draws from the whole row: a value alone gives no pieces. */
    public function viewData(mixed $value): RawCellViewData
    {
        return new RawCellViewData(null, StyleClasses::wrap($this->wraps));
    }
}
