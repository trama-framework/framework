<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * How heavy the letters of something are, on the scale of the panel. It is of
 * Trama as a whole: any component that has a weight takes one of these.
 */
enum Weight
{
    use KeyFromName;

    /** The weight of the text of the panel. The default. */
    case Normal;

    case Medium;

    case Bold;
}
