<?php

declare(strict_types=1);

namespace Trama\Screen\Panel;

use Trama\Screen\Theme\DarkMode;

/**
 * What the view of the panel shell receives.
 *
 * @internal
 */
final readonly class PanelShellData
{
    /**
     * @param  list<string>  $scriptUrls
     */
    public function __construct(
        public string $panelKey,
        public string $panelName,
        public string $homeUrl,
        public string $pageTitle,
        public ?string $logoUrl,
        public ?string $darkLogoUrl,
        public string $logoHeight,
        public string $themeCss,
        public DarkMode $darkMode,
        public string $stylesheetUrl,
        public array $scriptUrls,
    ) {}

    /**
     * The value the inherited scripts expect: "system", "light" or "dark".
     */
    public function defaultThemeMode(): string
    {
        return match ($this->darkMode) {
            DarkMode::FollowsTheSystem => 'system',
            DarkMode::AlwaysLight => 'light',
            DarkMode::AlwaysDark => 'dark',
        };
    }

    public function hasThemeSwitcher(): bool
    {
        return $this->darkMode === DarkMode::FollowsTheSystem;
    }
}
