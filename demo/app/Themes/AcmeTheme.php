<?php

declare(strict_types=1);

namespace App\Themes;

use Trama\Screen\Theme\ColorScale;
use Trama\Screen\Theme\CornerRadius;
use Trama\Screen\Theme\DarkMode;
use Trama\Screen\Theme\FontFile;
use Trama\Screen\Theme\Logo;
use Trama\Screen\Theme\TramaTheme;

/**
 * The look of an imaginary product, Acme: everything a theme can change.
 */
final class AcmeTheme extends TramaTheme
{
    public function primaryColor(): ColorScale
    {
        return new ColorScale(
            shade50: '#EEF2FF',
            shade100: '#E0E7FF',
            shade200: '#C7D2FE',
            shade300: '#A5B4FC',
            shade400: '#818CF8',
            shade500: '#6366F1',
            shade600: '#4F46E5',
            shade700: '#4338CA',
            shade800: '#3730A3',
            shade900: '#312E81',
            shade950: '#1E1B4B',
        );
    }

    public function bodyFont(): string
    {
        return 'IBM Plex Sans';
    }

    public function headingFont(): string
    {
        return 'IBM Plex Sans';
    }

    public function fontFiles(): array
    {
        return [
            new FontFile(family: 'IBM Plex Sans', weight: 400, path: 'resources/fonts/ibm-plex-sans-400.woff2'),
            new FontFile(family: 'IBM Plex Sans', weight: 600, path: 'resources/fonts/ibm-plex-sans-600.woff2'),
        ];
    }

    public function logo(): Logo
    {
        return new Logo(light: 'resources/brand/acme.svg', height: '2rem');
    }

    public function cornerRadius(): CornerRadius
    {
        return CornerRadius::Small;
    }

    public function hasShadows(): bool
    {
        return false;
    }

    public function darkMode(): DarkMode
    {
        return DarkMode::AlwaysLight;
    }
}
