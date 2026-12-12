<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\ByScreen;
use Trama\Screen\HorizontalAlignment;

/**
 * The classes of a piece that aligns its own lines: where they stand on
 * every screen and from each screen written, and, when any is written, the
 * class that makes the piece a box of its own, so a text that flows among
 * others has lines to align.
 *
 * @internal
 */
final readonly class Aligned
{
    /** @param  ByScreen<?HorizontalAlignment>  $alignment */
    public static function classes(ByScreen $alignment): string
    {
        $classes = StyleClasses::horizontalAlignment($alignment);

        return $classes === '' ? '' : 'trama-text-aligned '.$classes;
    }
}
