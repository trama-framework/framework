<?php

declare(strict_types=1);

namespace App\Themes;

use Trama\Screen\Theme\Logo;
use Trama\Screen\Theme\TramaTheme;

/**
 * The look of the demo: every default of Trama, with the logo of Trama itself.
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
}
