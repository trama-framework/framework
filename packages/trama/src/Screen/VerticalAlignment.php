<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * Where something stands in the height it has: at the top, in the middle or
 * at the bottom, as a person says it. It is of Trama as a whole, beside
 * HorizontalAlignment.
 */
enum VerticalAlignment
{
    /** The default. */
    case Top;

    case Center;

    case Bottom;
}
