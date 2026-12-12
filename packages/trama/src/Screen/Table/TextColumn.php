<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Closure;
use Illuminate\Support\HtmlString;
use LogicException;
use Trama\Data\Ref;
use Trama\Screen\Color;
use Trama\Screen\Part\IconPart;
use Trama\Screen\Piece\BadgePiece;
use Trama\Screen\Piece\Missing;
use Trama\Screen\Screen;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Service\Wraps;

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
    use HasColor;
    use Wraps;

    /** Whether each text is drawn in a badge: a badge column says it. */
    protected bool $inABadge = false;

    /** The function that answers the colour of the badge of each row, or null for the colour of color(): a badge column says it. */
    protected ?Closure $badgeColor = null;

    /** The icon of the badge each text is drawn in, or null for none: a badge column says it. */
    protected ?IconPart $icon = null;

    private ?Closure $format = null;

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
        // In a badge, the colour is the one of the badge.
        $classes = trim(StyleClasses::wrap($this->wraps).' '.($this->inABadge ? '' : StyleClasses::color($this->color)));
        // In a badge, a missing text draws the short dash of a missing badge; plain, it is missing when formatted to nothing.
        $content = match (true) {
            $this->inABadge => new HtmlString($this->badgeOf($row, $text)->draw()),
            $missing => new HtmlString(Missing::muted()),
            default => null,
        };

        return $content === null && $classes === '' && $this->format === null ? $cell : new TextCellViewData($text, $classes, $content);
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
     * The badge of one row: in the colour its function answers for the row,
     * or in the one of color(), on every screen and from each screen written.
     * A missing value has the badge of a missing value: its short dash.
     */
    private function badgeOf(mixed $row, string $text): BadgePiece
    {
        // A missing value asks its function nothing: it draws no badge, its short dash.
        if ($text === '') {
            return new BadgePiece(null);
        }

        if ($this->badgeColor !== null) {
            $color = ($this->badgeColor)($row);

            if (! $color instanceof Color) {
                throw new LogicException("The column [{$this->name}] has a badge whose function answered something that is not a Color: a ".get_debug_type($color).'.');
            }

            return new BadgePiece($text, $color, $this->icon);
        }

        $badge = new BadgePiece($text, $this->color->base ?? Color::Default, $this->icon);

        foreach (Screen::cases() as $screen) {
            $color = $this->color->screens[$screen->key()] ?? null;
            $badge = $color === null ? $badge : $badge->color($color, $screen);
        }

        return $badge;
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
