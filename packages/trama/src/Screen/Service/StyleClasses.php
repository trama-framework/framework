<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Shape;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/**
 * The classes of the stylesheet of the panel each service draws, written in
 * one place: a size, a colour, a weight, an alignment and a spacing look the
 * same on every component that has them.
 *
 * @internal
 */
final readonly class StyleClasses
{
    /**
     * The size of a text, a value, code or an avatar, on every screen and from each screen written; none for no size.
     *
     * @param  ByScreen<?Size>|ByScreen<Size>  $size
     */
    public static function size(ByScreen $size): string
    {
        return $size->classes(static fn (?Size $value): string => $value === null ? '' : 'trama-display-size-'.$value->key());
    }

    /**
     * The colour of a text, a label, a column or an icon: none for the colour of its place, and one from each screen written.
     *
     * @param  ByScreen<?Color>|ByScreen<Color>  $color
     */
    public static function color(ByScreen $color): string
    {
        return $color->classes(static fn (?Color $value): string => $value === null ? '' : 'trama-display-color-'.$value->key());
    }

    /**
     * The weight of a text or a label: none for the weight of its place, and one from each screen written.
     *
     * @param  ByScreen<?Weight>  $weight
     */
    public static function weight(ByScreen $weight): string
    {
        return $weight->classes(static fn (?Weight $value): string => $value === null ? '' : 'trama-display-weight-'.$value->key());
    }

    /**
     * The size of an icon: none for the one of its place, and one from each screen written.
     *
     * @param  ByScreen<?Size>  $size
     */
    public static function iconSize(ByScreen $size): string
    {
        return $size->classes(static fn (?Size $value): string => $value === null ? '' : 'trama-icon-size-'.$value->key());
    }

    /**
     * The colour of a badge, on every screen and from each screen written.
     *
     * @param  ByScreen<Color>  $color
     */
    public static function badge(ByScreen $color): string
    {
        return 'trama-badge '.$color->classes(static fn (Color $value): string => 'trama-badge-'.$value->key());
    }

    /**
     * Whether a text breaks in lines instead of staying on one: none for one line, and one from each screen written.
     *
     * @param  ByScreen<bool>  $wraps
     */
    public static function wrap(ByScreen $wraps): string
    {
        return $wraps->classes(static fn (bool $value): string => $value ? 'trama-wrap' : '');
    }

    /**
     * Whether something is hidden, read by a screen reader alone: none for seen, and one from each screen written.
     *
     * @param  ByScreen<bool>  $hidden
     */
    public static function hidden(ByScreen $hidden): string
    {
        return $hidden->classes(static fn (bool $value, bool $atAScreen): string => $value ? ($atAScreen ? 'trama-hidden' : 'fi-sr-only') : '');
    }

    /**
     * Whether a label stands below what it names: none for above, and one from each screen written.
     *
     * @param  ByScreen<bool>  $below
     */
    public static function below(ByScreen $below): string
    {
        return $below->classes(static fn (bool $value): string => $value ? 'trama-label-below' : '');
    }

    /**
     * The classes and the style of a text in so many lines at most: on every screen and from each screen written.
     *
     * @param  ByScreen<?int>  $lines
     * @return array{string, string}
     */
    public static function lineClamp(ByScreen $lines): array
    {
        return [$lines->classes(static fn (?int $value): string => $value === null ? '' : 'trama-line-clamp'), self::properties('--trama-line-clamp', $lines->written())];
    }

    /**
     * The classes and the style of a measure written as CSS writes it, the width, the height or the proportion of the two: on every screen and from each screen written. The style is not escaped yet.
     *
     * @param  'width'|'height'|'ratio'  $side
     * @param  ByScreen<?string>  $measure
     * @return array{string, string}
     */
    public static function measure(string $side, ByScreen $measure): array
    {
        return [$measure->classes(static fn (?string $value): string => $value === null ? '' : 'trama-'.$side), self::properties('--trama-'.$side, array_map(static fn (?string $text): ?string => $text === null ? null : Measure::alone($text), $measure->written()))];
    }

    /**
     * The shape a picture is cut to: none for the one of its component, and one from each screen written.
     *
     * @param  ByScreen<?Shape>|ByScreen<Shape>  $shape
     */
    public static function shape(ByScreen $shape): string
    {
        return $shape->classes(static fn (?Shape $value): string => $value === null ? '' : 'trama-shape-'.$value->key());
    }

    /**
     * Where a text stands across its room: none for the one it inherits, and one for each alignment written, on every screen or from a screen.
     *
     * @param  ByScreen<?HorizontalAlignment>  $alignment
     */
    public static function horizontalAlignment(ByScreen $alignment): string
    {
        return $alignment->classes(static fn (?HorizontalAlignment $value): string => $value === null ? '' : 'trama-align-'.$value->key());
    }

    /**
     * Where what a component holds stands in its height, or whether it stretches: none at the top on every screen, and one from each screen written.
     *
     * @param  ByScreen<VerticalAlignment>  $alignment
     */
    public static function verticalAlignment(ByScreen $alignment): string
    {
        return $alignment->classes(static fn (VerticalAlignment $value, bool $atAScreen): string => $value === VerticalAlignment::Top && ! $atAScreen ? '' : 'trama-vertical-align-'.$value->key());
    }

    /**
     * The space between the items of a container: none for the one of its place.
     *
     * @param  ByScreen<?Size>  $gap
     */
    public static function gap(ByScreen $gap): string
    {
        return $gap->classes(static fn (?Size $value): string => $value === null ? '' : 'trama-gap-'.$value->key());
    }

    /**
     * The space above and under a line: none by default, and "none" from a screen to undo a narrower one.
     *
     * @param  ByScreen<?Size>  $spacing
     */
    public static function spacing(ByScreen $spacing): string
    {
        return $spacing->classes(static fn (?Size $value, bool $atAScreen): string => $value === null ? ($atAScreen ? 'trama-separator-space-none' : '') : 'trama-separator-space-'.$value->key());
    }

    /**
     * The style of an option drawn with a value of its own: a custom property for what holds on every screen, and one named after each screen written, which the rule of that screen reads.
     *
     * @param  array<string, int|string|null>  $written  what is written, under "base" and under the key of each screen
     */
    private static function properties(string $property, array $written): string
    {
        $style = [];

        foreach ($written as $key => $value) {
            if ($value !== null) {
                $style[] = $property.($key === 'base' ? '' : '-'.$key).': '.$value;
            }
        }

        return implode('; ', $style);
    }
}
