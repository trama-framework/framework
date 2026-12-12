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
    use KeyFromName;

    /** The default. */
    case Top;

    case Center;

    case Bottom;

    /**
     * As tall as the height it has: each item of a grid or of a row the height
     * of the tallest of its row, what a section or a display holds the whole
     * height left. What grows is what has a frame.
     */
    case Stretch;
}
