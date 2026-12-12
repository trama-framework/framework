<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Closure;
use LogicException;
use Trama\Data\Ref;
use Trama\Screen\Badge;
use Trama\Screen\Color;
use Trama\Screen\Service\Wraps;
use Trama\Screen\Tint;

/**
 * A column that shows a value as text, in the colour color() says, as
 * format() writes it. A reference to another record is shown by its label.
 * For a cell built from other pieces, an icon, an avatar, a picture, a
 * swatch, the column is raw().
 *
 * @extends Column<TextCellViewData>
 */
class TextColumn extends Column
{
    use AlignsItsCells;
    use Wraps;

    /** The colour of the badge each text is drawn in, or null for a text drawn plain: a badge column says it. */
    protected Color|Closure|null $badge = null;

    private bool $wraps = false;

    private ?Closure $format = null;

    private Color|Closure|null $color = null;

    /**
     * What the colour of the text of each row means; the theme gives the
     * shade. It holds for every row, unless it is a function, which receives
     * the row and answers its colour. By default the colour of the table.
     *
     * @param  Color|Closure(never): Color  $color  a function receives the row, of the type the source answers
     */
    public function color(Color|Closure $color): static
    {
        return clone ($this, ['color' => $color]);
    }

    /**
     * What the cell shows, written by the project from the row: a cut, a
     * join of two properties, a translation. The function receives the row
     * and answers the text, or null for a missing value, drawn as a short
     * dash. The text is escaped as any value. It changes only what is shown:
     * the sort and the filters ask the API by the name of the column.
     *
     * @param  Closure(never): ?string  $format  receives the row, of the type the source answers
     */
    public function format(Closure $format): static
    {
        return clone ($this, ['format' => $format]);
    }

    /**
     * What the view of a cell receives, for one row: the text of its value,
     * as format() writes it, in its badge when the column draws one.
     *
     * @internal Called by the renderer of a table.
     */
    final public function cellOf(mixed $row): TextCellViewData
    {
        $cell = $this->viewData(data_get($row, $this->name));
        $text = $this->format === null ? $cell->text : $this->formatted($row);
        // A text the project formatted to nothing is missing: a short dash takes its place.
        $missing = $this->format !== null && ($text === null || $text === '');
        $text ??= '';
        $badge = $this->badgeOf($row, $text);
        $color = $this->colorOf($row);

        return $badge === null && ! $this->wraps && $this->format === null && $color === null ? $cell : new TextCellViewData($text, $badge, $this->wraps, $missing && $badge === null, $color);
    }

    /** The class of the colour of one row, or null for the colour of the table. */
    private function colorOf(mixed $row): ?string
    {
        if ($this->color === null) {
            return null;
        }

        $color = $this->color instanceof Closure ? ($this->color)($row) : $this->color;

        if (! $color instanceof Color) {
            throw new LogicException("The column [{$this->name}] has a colour whose function answered something that is not a Color: a ".get_debug_type($color).'.');
        }

        return Tint::classOf($color);
    }

    /** The text the function of format() answered for a row: a text, or null for a missing one. */
    private function formatted(mixed $row): ?string
    {
        /** @var Closure $format */
        $format = $this->format;
        $text = $format($row);

        if ($text !== null && ! is_string($text)) {
            throw new LogicException("The column [{$this->name}] has a format whose function answered something that is not a text or null: a ".get_debug_type($text).'.');
        }

        return $text;
    }

    /**
     * The classes of the badge of one row, or null when the column has no
     * badge. A missing value has the badge of a missing value: its short dash.
     */
    private function badgeOf(mixed $row, string $text): ?string
    {
        if ($this->badge === null) {
            return null;
        }

        if ($text === '') {
            return TextCellViewData::MISSING;
        }

        $color = $this->badge instanceof Closure ? ($this->badge)($row) : $this->badge;

        if (! $color instanceof Color) {
            throw new LogicException("The column [{$this->name}] has a badge whose function answered something that is not a Color: a ".get_debug_type($color).'.');
        }

        return Badge::classOf($color);
    }

    public function view(): string
    {
        return 'trama::table.columns.text';
    }

    public function viewData(mixed $value): TextCellViewData
    {
        return new TextCellViewData(
            text: match (true) {
                is_string($value) => $value,
                is_int($value), is_float($value) => (string) $value,
                $value instanceof Ref => $value->label,
                default => '',
            },
        );
    }
}
