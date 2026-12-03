<?php

declare(strict_types=1);

namespace App\Themes;

use Trama\Screen\Theme\DarkMode;
use Trama\Screen\Theme\Logo;
use Trama\Screen\Theme\TramaTheme;

/**
 * The look of the demo: the defaults of Trama, with the logo of Trama itself,
 * always in dark.
 */
final class DemoTheme extends TramaTheme
{
    public function logo(): Logo
    {
        return new Logo(
            light: 'resources/brand/trama.svg',
            dark: 'resources/brand/trama-on-dark.svg',
        );
    }

    public function darkMode(): DarkMode
    {
        return DarkMode::AlwaysDark;
    }
}
