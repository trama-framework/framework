<?php

declare(strict_types=1);

namespace Trama\Screen\Icon;

/**
 * A set of icons: an enum whose cases are icons. Wherever a project gives an
 * icon, it gives a case of an enum that implements this.
 *
 * Trama ships one, Icon. A project writes its own for its own icons, and says
 * where the SVG file of each case is, for the size it is asked for. A project
 * with one drawing for each icon ignores the size.
 */
interface IconSet
{
    /**
     * The full path of the SVG file of this icon, in the drawing for a size.
     */
    public function svgPath(IconSize $size): string;
}
