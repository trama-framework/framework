<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * The shape a picture is cut to: an image and an avatar. It is of Trama as
 * a whole, as Size, Weight and Color are.
 */
enum Shape
{
    use KeyFromName;

    /** The picture as it came, not cut. An avatar with no picture draws nothing. */
    case None;

    /** Square corners. */
    case Square;

    /** Rounded corners. */
    case Rounded;

    /** A circle, when the picture is as wide as it is tall. The default of an avatar. */
    case Circle;
}
