<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use DateTimeImmutable;
use Illuminate\Support\HtmlString;
use Trama\Answered;
use Trama\Data\Ref;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\Place;
use Trama\Screen\Piece\Places;
use Trama\Screen\Piece\TextPiece;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Service\Wraps;

/**
 * A column that shows one value of each row, of one type: the one the class
 * of the model declares for the property the column names. Each type has its
 * column, and a project writes the one of its type with the column factory,
 * never this class: text(), number(), boolean(), date(), dateTime(), ref(),
 * and badge() for a text in a badge.
 *
 * A value of another type is refused, naming the column, what it reads and
 * what it received. Null is accepted by every one, for a property declared
 * with "?": an absent value draws a short dash. The value is drawn by the
 * piece of its type, the one a display and a raw() cell draw it with.
 *
 * @extends Column<TextCellViewData>
 */
abstract class ValueColumn extends Column
{
    use AlignsItsCells;
    use HasColor;
    use Wraps;

    /**
     * What the column reads, as a refusal says it: "a text", "a number".
     *
     * @internal
     */
    abstract protected function reads(): string;

    /**
     * The piece of the type of the column, for a value of that type or for
     * null; null for a value of another type, which the column refuses.
     *
     * @internal
     */
    abstract protected function pieceOf(mixed $value, CellFactory $cell): ?TextPiece;

    /**
     * What the cell of a row draws, given the piece of its value: that
     * piece, or what the column draws in its place from the row.
     *
     * @internal
     */
    abstract protected function shown(TextPiece $value, mixed $row): Piece;

    /**
     * What the view of a cell receives, for one row.
     *
     * @internal Called by the renderer of a table.
     */
    final public function cellOf(mixed $row): TextCellViewData
    {
        return $this->cell($this->shown($this->read(data_get($row, $this->name)), $row));
    }

    final public function view(): string
    {
        return 'trama::table.columns.text';
    }

    /** The cell of a value alone, with no row: the piece of its type. */
    final public function viewData(mixed $value): TextCellViewData
    {
        return $this->cell($this->read($value));
    }

    /** The piece of a value read from a row, or the refusal of a value of another type. */
    private function read(mixed $value): TextPiece
    {
        return $this->pieceOf($value, new CellFactory)
            ?? throw new ColumnException("The column [{$this->name}] reads {$this->reads()}, and received ".self::named($value).'.');
    }

    /** The cell: the piece drawn, and the classes of the column around it. */
    private function cell(Piece $piece): TextCellViewData
    {
        return new TextCellViewData(new HtmlString(Places::draw($piece, Place::Cell)), $this->textClasses());
    }

    /**
     * The classes of the text of each cell: whether it breaks in lines, and
     * its colour, on each screen.
     *
     * @internal
     */
    protected function textClasses(): string
    {
        return trim(StyleClasses::wrap($this->wraps).' '.StyleClasses::color($this->color));
    }

    /** What a value is, as a refusal of a column names it: by the type a column reads, or as it is described everywhere. */
    private static function named(mixed $value): string
    {
        return match (true) {
            is_string($value) => 'a text',
            is_int($value), is_float($value) => 'a number',
            is_bool($value) => 'a boolean',
            $value instanceof DateTimeImmutable => 'a date',
            $value instanceof Ref => 'a reference',
            default => Answered::describe($value),
        };
    }
}
