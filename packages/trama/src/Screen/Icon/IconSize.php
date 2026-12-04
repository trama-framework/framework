<?php

declare(strict_types=1);

namespace Trama\Screen\Icon;

/**
 * The sizes an icon is drawn in, in pixels. The place that draws an icon says
 * the size, and an icon set answers with the drawing made for it: a large
 * drawing made small is not the small drawing.
 */
enum IconSize: int
{
    case Large = 24;

    case Medium = 20;

    case Small = 16;
}
