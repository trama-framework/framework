<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures;

use Trama\Screen\Theme\ColorScale;
use Trama\Screen\Theme\CornerRadius;
use Trama\Screen\Theme\DarkMode;
use Trama\Screen\Theme\FontFile;
use Trama\Screen\Theme\Logo;
use Trama\Screen\Theme\TramaTheme;

final class BrandedTheme extends TramaTheme
{
    public function primaryColor(): ColorScale
    {
        return new ColorScale(
            shade50: '#E6F5FA',
            shade100: '#CCEBF5',
            shade200: '#99D6EB',
            shade300: '#66C2E1',
            shade400: '#33ADD7',
            shade500: '#0099CD',
            shade600: '#007AA4',
            shade700: '#005C7B',
            shade800: '#003D52',
            shade900: '#001F29',
            shade950: '#00141A',
        );
    }

    public function bodyFont(): string
    {
        return 'Proxima Nova';
    }

    public function fontFiles(): array
    {
        return [
            new FontFile(family: 'Proxima Nova', weight: 400, path: 'fonts/proxima-regular.woff2'),
        ];
    }

    public function logo(): Logo
    {
        return new Logo(light: 'brand/acme.svg', dark: 'brand/acme-white.svg', height: '2rem');
    }

    public function cornerRadius(): CornerRadius
    {
        return CornerRadius::None;
    }

    public function hasShadows(): bool
    {
        return false;
    }

    public function darkMode(): DarkMode
    {
        return DarkMode::AlwaysDark;
    }
}
