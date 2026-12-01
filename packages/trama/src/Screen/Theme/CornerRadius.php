<?php

declare(strict_types=1);

namespace Trama\Screen\Theme;

/**
 * How round the corners of a panel are. Medium is the shape inherited from Filament.
 */
enum CornerRadius
{
    case None;
    case Small;
    case Medium;
    case Large;
}
