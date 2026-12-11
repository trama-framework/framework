<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use LogicException;
use Trama\Data\Ref;
use Trama\Screen\Avatar;
use Trama\Screen\Badge;
use Trama\Screen\Color;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSet;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Picture;
use Trama\Screen\Shape;
use Trama\Screen\Size;
use Trama\Screen\Swatch;
use Trama\Screen\Tint;
use Trama\Screen\VerticalAlignment;

/**
 * A column that shows a value as text. A reference to another record is
 * shown by its label.
 *
 * @extends Column<TextCellViewData>
 */
class TextColumn extends Column
{
    private ?string $avatarProperty = null;

    private Shape|Closure $avatarShape = Shape::Circle;

    private Color|Closure|null $badge = null;

    private bool $wraps = false;

    private VerticalAlignment|Closure $verticalAlignment = VerticalAlignment::Top;

    private ?Closure $format = null;

    private IconSet|Closure|null $icon = null;

    private Color|Closure|null $color = null;

    private ?Closure $swatch = null;

    private ?string $imageProperty = null;

    private Size $imageSize = Size::Small;

    /**
     * A picture in the place of the text of each row: a logo, a photo, a
     * preview, at the address a property of the row gives, at a height of
     * the scale of the panel; the row grows to it. The text is its
     * alternative: a screen reader reads it, and it is seen where the picture
     * does not load. A row with no address draws its text. For the small
     * round picture of a person, before the text, see avatar().
     */
    public function image(string $property, Size $size = Size::Small): static
    {
        $this->imageProperty = $property;
        $this->imageSize = $size;

        return $this;
    }

    /**
     * A small square of a colour before the text of each row, such as the
     * colour of a label. The function receives the row and answers the
     * colour as the API writes it in hexadecimal, "d73a4a" or "#0e8a16"; null,
     * or a colour not written so, draws none for that row.
     *
     * @param  Closure(never): ?string  $color  receives the row, of the type the source answers
     */
    public function swatch(Closure $color): static
    {
        $this->swatch = $color;

        return $this;
    }

    /**
     * An icon in the place of the text of each row, for a yes or no or a
     * state, in the colour of color(). The text stays, for a screen reader.
     * It holds for every row, unless it is a function, which receives the row
     * and answers its icon, or null to draw the text of that row.
     *
     * @param  IconSet|Closure(never): ?IconSet  $icon  a function receives the row, of the type the source answers
     */
    public function icon(IconSet|Closure $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /**
     * What the colour of the text, or of the icon, of each row means; the
     * theme gives the shade. It holds for every row, unless it is a
     * function, which receives the row and answers its colour. By default
     * the colour of the table.
     *
     * @param  Color|Closure(never): Color  $color  a function receives the row, of the type the source answers
     */
    public function color(Color|Closure $color): static
    {
        $this->color = $color;

        return $this;
    }

    /**
     * What the cell shows, written by the project from the row: a cut, a
     * join of two properties, a translation. The function receives the row
     * and answers the text, or null for a missing value, drawn as a short
     * dash. The text is escaped as any value. It changes only what is shown:
     * the sort and the filters ask the API by the name of the column. A
     * badge shows the formatted text; an avatar is not changed.
     *
     * @param  Closure(never): ?string  $format  receives the row, of the type the source answers
     */
    public function format(Closure $format): static
    {
        $this->format = $format;

        return $this;
    }

    /**
     * Where the content of each cell stands in the height of its row, which
     * is the height of its tallest cell: at the top, the default, in the
     * middle or at the bottom, as the vertical alignment of a column of
     * Filament. It holds for every row, unless it is a function, which
     * receives the row and answers its alignment. An avatar in the cell
     * follows it.
     *
     * @param  VerticalAlignment|Closure(never): VerticalAlignment  $alignment  a function receives the row, of the type the source answers
     */
    public function verticalAlignment(VerticalAlignment|Closure $alignment): static
    {
        $this->verticalAlignment = $alignment;

        return $this;
    }

    /**
     * Where the content of the cell of one row stands in the height of its
     * row.
     *
     * @internal Called by the renderer of a table.
     */
    final public function verticalAlignmentOf(mixed $row): VerticalAlignment
    {
        $alignment = $this->verticalAlignment instanceof Closure ? ($this->verticalAlignment)($row) : $this->verticalAlignment;

        if (! $alignment instanceof VerticalAlignment) {
            throw new LogicException("The column [{$this->name}] has a vertical alignment whose function answered something that is not a VerticalAlignment: a ".get_debug_type($alignment).'.');
        }

        return $alignment;
    }

    /**
     * The text breaks in lines where it needs to, instead of staying on one
     * line and widening the table: for a title or a message.
     */
    public function wrap(): static
    {
        $this->wraps = true;

        return $this;
    }

    /**
     * The text of each row drawn as a badge: in a small rounded label, on a
     * background of its colour, so a state reads at a glance. The colour
     * holds for every row, unless it is a function, which receives the row
     * and answers its colour. A missing value draws no badge, and a short
     * dash takes its place.
     *
     * @param  Color|Closure(never): Color  $color  a function receives the row, of the type the source answers
     */
    public function badge(Color|Closure $color): static
    {
        $this->badge = $color;

        return $this;
    }

    /**
     * A picture before the text of each row, at its size: an avatar, at the
     * address the property of the row gives (dots reach nested values). The
     * shape holds for every row, unless it is a function, which receives the
     * row and answers its shape. With no address, or a picture that does not
     * load, the initials of the text are drawn in its place; with Shape::None,
     * nothing. The picture is decoration: a screen reader reads the text.
     *
     * @param  Shape|Closure(never): Shape  $shape  a function receives the row, of the type the source answers
     */
    public function avatar(string $property, Shape|Closure $shape = Shape::Circle): static
    {
        $this->avatarProperty = $property;
        $this->avatarShape = $shape;

        return $this;
    }

    /**
     * What the view of a cell receives, for one row: the text of its value
     * and, for a column with an avatar, the avatar of that row.
     *
     * @internal Called by the renderer of a table.
     */
    final public function cellOf(mixed $row, ?IconRenderer $icons = null): TextCellViewData
    {
        $cell = $this->viewData(data_get($row, $this->name));
        $text = $this->format === null ? $cell->text : $this->formatted($row);
        // A text the project formatted to nothing is missing: a short dash takes its place.
        $missing = $this->format !== null && ($text === null || $text === '');
        $text ??= '';
        $badge = $this->badgeOf($row, $text);
        $color = $this->colorOf($row);

        if ($this->icon !== null && $this->swatch !== null) {
            throw new LogicException("The column [{$this->name}] has both an icon and a swatch. An icon takes the place of the text, and a swatch stands before it: write one of them.");
        }
        $content = $missing || $text === '' ? null : $this->contentOf($row, $text, $icons, $badge);

        if ($this->avatarProperty === null) {
            return $badge === null && ! $this->wraps && $this->format === null && $color === null && $content === null ? $cell : new TextCellViewData($text, null, $badge, $this->wraps, $missing && $badge === null, $content, $color);
        }

        if ($this->icon !== null || $this->swatch !== null) {
            throw new LogicException("The column [{$this->name}] has both ".($this->icon === null ? 'a swatch' : 'an icon').' and an avatar. '.($this->icon === null ? 'Each stands before the text' : 'An icon takes the place of the text, and an avatar stands before it').': write one of them.');
        }

        $url = data_get($row, $this->avatarProperty);
        $shape = $this->avatarShape instanceof Closure ? ($this->avatarShape)($row) : $this->avatarShape;

        if (! $shape instanceof Shape) {
            throw new LogicException("The column [{$this->name}] has an avatar whose function answered something that is not a Shape: a ".get_debug_type($shape).'.');
        }

        // The avatar is not formatted: its initials come from the value itself.
        return new TextCellViewData($text, Avatar::of(is_string($url) ? $url : null, $shape, $cell->text), $badge, $this->wraps, $missing && $badge === null, null, $color);
    }

    /** The text of one row with its swatch before it, or null for a column with none, or a row whose colour is none. */
    private function swatchOf(mixed $row, string $text, ?string $badge): ?Htmlable
    {
        if ($this->swatch === null) {
            return null;
        }

        $color = ($this->swatch)($row);

        if ($color !== null && ! is_string($color)) {
            throw new LogicException("The column [{$this->name}] has a swatch whose function answered something that is not a text or null: a ".get_debug_type($color).'.');
        }

        $swatch = Swatch::of($color);

        if ($swatch === null) {
            return null;
        }

        return new HtmlString('<span class="trama-with-swatch">'.$swatch->toHtml().($badge === null ? e($text) : '<span class="'.e($badge).'">'.e($text).'</span>').'</span>');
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

    /**
     * What is drawn in the place of the text of one row, or null for the
     * text: an icon, with the text for a screen reader.
     */
    private function contentOf(mixed $row, string $text, ?IconRenderer $icons, ?string $badge): ?Htmlable
    {
        if ($this->imageProperty !== null) {
            if ($this->icon !== null || $this->swatch !== null || $this->avatarProperty !== null) {
                throw new LogicException("The column [{$this->name}] has an image and ".($this->icon !== null ? 'an icon' : ($this->swatch !== null ? 'a swatch' : 'an avatar')).'. An image takes the place of the text: write one of them.');
            }

            $url = data_get($row, $this->imageProperty);
            $picture = Picture::of(is_string($url) ? $url : null, $this->imageSize, $text);

            if ($picture !== null) {
                return new HtmlString($picture->toHtml());
            }
        }

        if ($this->icon === null) {
            return $this->swatchOf($row, $text, $badge);
        }

        $icon = $this->icon instanceof Closure ? ($this->icon)($row) : $this->icon;

        if ($icon === null) {
            return null;
        }

        if (! $icon instanceof IconSet) {
            throw new LogicException("The column [{$this->name}] has an icon whose function answered something that is not an icon: a ".get_debug_type($icon).'.');
        }

        $drawn = ($icons ?? new IconRenderer)->render($icon, IconSize::Medium, 'trama-value-icon');

        return new HtmlString($drawn->toHtml().'<span class="fi-sr-only">'.e($text).'</span>');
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
