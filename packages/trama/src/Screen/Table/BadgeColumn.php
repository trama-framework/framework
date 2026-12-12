<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Closure;
use Trama\Screen\Color;
use Trama\Screen\Part\HasIcon;

/**
 * A column that shows the text of each row in a badge: in a small rounded
 * label, on a background of its colour, so a state reads at a glance. A
 * missing value draws no badge, and a short dash takes its place. Its badge
 * is the badge piece, with icon() before its text. It has what a text
 * column has: format(), wrap(), horizontalAlignment(), verticalAlignment().
 */
final class BadgeColumn extends TextColumn
{
    use HasIcon;

    /**
     * A badge column of this name, in this colour.
     *
     * @internal Built by ColumnFactory::badge().
     *
     * @param  Color|Closure(never): Color  $color  a function receives the row, of the type the source answers
     */
    public static function of(string $name, Color|Closure $color): self
    {
        return clone (new self($name), ['badge' => $color]);
    }
}
