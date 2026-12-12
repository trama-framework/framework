<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * Where something stands across the room it has: at the left, in the center
 * or at the right, as a person says it. It is of Trama as a whole.
 */
enum HorizontalAlignment
{
    use KeyFromName;

    /** The default. */
    case Left;

    case Center;

    case Right;
}
