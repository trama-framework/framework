<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use LogicException;
use Trama\Screen\Avatar;
use Trama\Screen\Color;
use Trama\Screen\Grammar;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Icon\IconSet;
use Trama\Screen\Picture;
use Trama\Screen\Shape;
use Trama\Screen\Size;
use Trama\Screen\Swatch;
use Trama\Screen\Weight;

/**
 * One value of a display: a label, and a text already written by the project.
 * How large, how heavy and in which colour it is drawn can be said; nothing
 * else. Trama formats nothing: a currency, a date or capitals are written
 * before the text is handed over.
 */
final class DisplayValue
{
    private Size $size = Size::Medium;

    private Color $color = Color::Default;

    private Weight $weight = Weight::Normal;

    private ?string $avatarUrl = null;

    private ?Shape $avatarShape = null;

    private ?Color $badge = null;

    private HorizontalAlignment $horizontalAlignment = HorizontalAlignment::Left;

    private ?IconSet $icon = null;

    private ?string $swatch = null;

    private ?string $imageUrl = null;

    /** @var ?array<array-key, scalar|null> */
    private ?array $entries = null;

    private int $shown = 10;

    private bool $code = false;

    private Grammar $grammar = Grammar::Plain;

    private Size $imageSize = Size::Medium;

    /**
     * Refused, with a message: a value takes more room in columns of the
     * block factory, whose widths() say how much.
     */
    public function wide(): never
    {
        throw new LogicException("The value [{$this->label}] of a display is written wide(), which is gone. A value takes more room in columns: \$block->columns([\$display->value('{$this->label}', ...), \$display->value(...)])->widths([2, 1]).");
    }

    /**
     * @internal A project builds a value with the display factory.
     *
     * @param  ?string  $text  the value, written; null or the empty text when it is missing
     */
    public function __construct(
        public readonly string $label,
        public readonly ?string $text,
    ) {}

    /** How large the value is drawn. The label keeps its size. The default is Size::Medium. */
    public function size(Size $size): static
    {
        $this->size = $size;

        return $this;
    }

    /** What the colour of the value means; the theme gives the shade. The default is Color::Default. */
    public function color(Color $color): static
    {
        $this->color = $color;

        return $this;
    }

    /** How heavy the letters of the value are. The default is Weight::Normal. */
    public function weight(Weight $weight): static
    {
        $this->weight = $weight;

        return $this;
    }

    /**
     * A picture before the text, at its size: an avatar of a person or an
     * organisation, at the address the project gives. With no address, or a
     * picture that does not load, the initials of the text are drawn in its
     * place; with Shape::None, nothing. The picture is decoration: a screen
     * reader reads the text.
     */
    public function avatar(?string $url, Shape $shape = Shape::Circle): static
    {
        $this->avatarUrl = $url;
        $this->avatarShape = $shape;

        return $this;
    }

    /**
     * The avatar before the text, or null for a value with none.
     *
     * @internal
     */
    public function resolvedAvatar(): ?Avatar
    {
        return $this->avatarShape === null ? null : Avatar::of($this->avatarUrl, $this->avatarShape, $this->text ?? '');
    }

    /**
     * The text drawn as a badge: in a small rounded label, on a background
     * of the colour given, so a state reads at a glance. The text is the one
     * of the value; a missing value draws no badge, and keeps its short dash.
     */
    public function badge(Color $color): static
    {
        $this->badge = $color;

        return $this;
    }

    /**
     * The colour of the badge of the value, or null for a value with none.
     *
     * @internal
     */
    public function resolvedBadge(): ?Color
    {
        return $this->badge;
    }

    /**
     * An icon in the place of the text, for a yes or no or a state: drawn at
     * the size of the value and in its colour. The text stays, for a screen
     * reader. Null draws the text, so a function of the record may answer an
     * icon for some records only. A missing value keeps its short dash.
     */
    public function icon(?IconSet $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /**
     * The text is drawn as code.
     *
     * @internal A project builds code with the display factory.
     */
    public function asCode(): static
    {
        $this->code = true;

        return $this;
    }

    /**
     * The language the code is written in: its words are coloured as that
     * language colours them, in the light theme and in the dark one. The
     * colours are worked out on the server; nothing is added to the page in
     * the browser. Without it, the code is drawn as it is written. Only for
     * code: a value of text is refused.
     */
    public function grammar(Grammar $grammar): static
    {
        $this->grammar = $grammar;

        return $this;
    }

    /**
     * The language of the code, for its colours.
     *
     * @internal
     */
    public function resolvedGrammar(): Grammar
    {
        return $this->grammar;
    }

    /**
     * Whether the text is drawn as code.
     *
     * @internal
     */
    public function isCode(): bool
    {
        return $this->code;
    }

    /**
     * The keys and values the value shows, and how many lines of them.
     *
     * @internal A project builds keys and values with the display factory.
     *
     * @param  array<array-key, scalar|null>  $entries
     */
    public function withEntries(array $entries, int $shown): static
    {
        $this->entries = $entries;
        $this->shown = $shown;

        return $this;
    }

    /**
     * The keys and values the value shows, the lines shown and how many more
     * there are, or null for a value that is a text.
     *
     * @internal
     *
     * @return ?array{array<array-key, scalar|null>, int}
     */
    public function resolvedEntries(): ?array
    {
        if ($this->entries === null) {
            return null;
        }

        return [array_slice($this->entries, 0, $this->shown, true), max(0, count($this->entries) - $this->shown)];
    }

    /**
     * A picture in the place of the text: a logo, a photo, a preview, at the
     * address the project gives, at a height of the scale of the panel. The
     * text is its alternative: a screen reader reads it, and it is seen where
     * the picture does not load. With no address, the text is drawn. For the
     * small round picture of a person, before the text, see avatar().
     */
    public function image(?string $url, Size $size = Size::Medium): static
    {
        $this->imageUrl = $url;
        $this->imageSize = $size;

        return $this;
    }

    /**
     * The picture in the place of the text, or null for a value with none.
     *
     * @internal
     */
    public function resolvedImage(): ?Picture
    {
        return Picture::of($this->imageUrl, $this->imageSize, (string) $this->text);
    }

    /**
     * A small square of a colour before the text, such as the colour of a
     * label: the colour as the API writes it in hexadecimal, "d73a4a" or
     * "#0e8a16". A colour that is null, or not written so, draws none.
     */
    public function swatch(?string $color): static
    {
        $this->swatch = $color;

        return $this;
    }

    /**
     * The swatch before the text, or null for a value with none.
     *
     * @internal
     */
    public function resolvedSwatch(): ?Swatch
    {
        return Swatch::of($this->swatch);
    }

    /**
     * The icon in the place of the text, or null for a value drawn as text.
     *
     * @internal
     */
    public function resolvedIcon(): ?IconSet
    {
        return $this->icon;
    }

    /**
     * Where the value stands across its room, its label and its text
     * together: at the left, the default, in the center or at the right. A
     * text that breaks keeps it in each line, and an avatar moves with its
     * text. It is of this value alone: a container gives its values none.
     */
    public function horizontalAlignment(HorizontalAlignment $alignment): static
    {
        $this->horizontalAlignment = $alignment;

        return $this;
    }

    /** Where the value stands across its room. */
    public function resolvedHorizontalAlignment(): HorizontalAlignment
    {
        return $this->horizontalAlignment;
    }

    /** How large the value is drawn. */
    public function resolvedSize(): Size
    {
        return $this->size;
    }

    /** What the colour of the value means. */
    public function resolvedColor(): Color
    {
        return $this->color;
    }

    /** How heavy the letters of the value are. */
    public function resolvedWeight(): Weight
    {
        return $this->weight;
    }
}
