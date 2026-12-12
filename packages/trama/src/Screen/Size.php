<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * How large something is drawn, on the scale of the panel. It is of Trama as
 * a whole: any component that has a size takes one of these, and never a
 * number of pixels.
 */
enum Size
{
    use KeyFromName;

    case Small;

    /** The size of the text of the panel. The default. */
    case Medium;

    case Large;

    case ExtraLarge;
}
