<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Trama\Screen\Avatar;
use Trama\Screen\Color;
use Trama\Screen\Shape;
use Trama\Screen\Size;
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

    private bool $wide = false;

    /**
     * The value takes the room of two values of the display, for a text that
     * needs it, such as a name. On a narrow display, one value a line, as
     * every value.
     */
    public function wide(): static
    {
        $this->wide = true;

        return $this;
    }

    /**
     * Whether the value takes the room of two.
     *
     * @internal
     */
    public function isWide(): bool
    {
        return $this->wide;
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
