<?php

declare(strict_types=1);

namespace Trama\Screen\Theme;

/** Whether a panel is shown in light or in dark. */
enum DarkMode
{
    case FollowsTheSystem;
    case AlwaysLight;
    case AlwaysDark;
}
