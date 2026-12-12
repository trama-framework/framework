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
 * is the badge piece, with icon() before its text. Its colour is the one of
 * color(), on every screen or from a screen, the colour of every row; or,
 * data of each row, the one the function of badge() answers for it. It has
 * what a text column has: format(), wrap(), horizontalAlignment(),
 * verticalAlignment().
 */
final class BadgeColumn extends TextColumn
{
    use HasIcon;

    /**
     * A badge column of this name, its colour answered for each row by the
     * function, or the one of color() with none.
     *
     * @internal Built by ColumnFactory::badge().
     *
     * @param  ?Closure(never): Color  $color  receives the row, of the type the source answers
     */
    public static function of(string $name, ?Closure $color): self
    {
        return clone (new self($name), ['inABadge' => true, 'badgeColor' => $color]);
    }
}
