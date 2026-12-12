<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Size;
use Trama\Screen\Tint;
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

    /** The colour of a text, a value or an icon; none for the colour of the place. */
    public static function color(?Color $color): string
    {
        return $color === null ? '' : Tint::classOf($color);
    }

    /** The weight of a text or a value; none for the weight of the place. */
    public static function weight(?Weight $weight): string
    {
        return $weight === null ? '' : 'trama-display-weight-'.$weight->key();
    }

    /**
     * Where a value stands across its room: none at the left on every screen, and one from each screen written.
     *
     * @param  ByScreen<HorizontalAlignment>  $alignment
     */
    public static function horizontalAlignment(ByScreen $alignment): string
    {
        return $alignment->classes(static fn (HorizontalAlignment $value, bool $atAScreen): string => $value === HorizontalAlignment::Left && ! $atAScreen ? '' : 'trama-align-'.strtolower($value->name));
    }

    /**
     * Where what a component holds stands in its height: none at the top on every screen, and one from each screen written.
     *
     * @param  ByScreen<VerticalAlignment>  $alignment
     */
    public static function verticalAlignment(ByScreen $alignment): string
    {
        return $alignment->classes(static fn (VerticalAlignment $value, bool $atAScreen): string => $value === VerticalAlignment::Top && ! $atAScreen ? '' : 'trama-vertical-align-'.strtolower($value->name));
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
}
