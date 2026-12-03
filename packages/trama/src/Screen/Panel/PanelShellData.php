<?php

declare(strict_types=1);

namespace Trama\Screen\Panel;

use Trama\Screen\Theme\DarkMode;

/**
 * What the views that draw a panel receive about it: its name, its logo, its
 * theme and who is signed in. The shell of a panel and its login page are both
 * drawn from it, and a login page of a project receives it in LoginViewData.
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
        public ?string $userName = null,
        public ?string $userEmail = null,
        public ?string $logoutUrl = null,
    ) {}

    /** The first letters of the name of who is signed in, for where a picture would be. */
    public function userInitials(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->userName)) ?: [];
        $letters = mb_substr($words[0] ?? '', 0, 1).(count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1) : '');

        return mb_strtoupper($letters);
    }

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

    /** Whether the person may choose between light and dark: only when the theme follows the system. */
    public function hasThemeSwitcher(): bool
    {
        return $this->darkMode === DarkMode::FollowsTheSystem;
    }
}
