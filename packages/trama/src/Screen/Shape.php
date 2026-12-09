<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * The shape a picture is cut to, such as an avatar. It is of Trama as a
 * whole, as Size, Weight and Color are.
 */
enum Shape
{
    /** The picture as it came, not cut. With no picture, nothing is drawn. */
    case None;

    case Square;

    /** A square with rounded corners. */
    case Rounded;

    /** The default. */
    case Circle;
}
