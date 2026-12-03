<?php

declare(strict_types=1);

namespace Trama\Screen\Panel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;
use Trama\Data\Session;
use Trama\Instantiator;
use Trama\Screen\Assets\AssetFiles;
use Trama\Screen\Http\RequireSession;
use Trama\Screen\Theme\ThemeStylesheet;

/**
 * Builds what the shell view needs for one panel and one page title.
 *
 * @internal
 */
final readonly class PanelShell
{
    public function __construct(
        private Instantiator $instantiator,
        private UrlGenerator $url,
        private AssetFiles $assets,
        private ThemeStylesheet $stylesheet,
        private Application $application,
        private Request $request,
    ) {}

    public function data(Panel $panel, string $pageTitle): PanelShellData
    {
        $theme = $this->instantiator->make($panel->theme());
        $key = PanelRoutes::key($panel);

        $fontUrls = [];

        foreach ($theme->fontFiles() as $index => $fontFile) {
            $fontUrls[] = $this->url->route("trama.{$key}.font", ['index' => $index, 'v' => $this->version($fontFile->path)]);
        }

        $logo = $theme->logo();
        $session = $this->request->attributes->get(RequireSession::ATTRIBUTE);
        $session = $session instanceof Session ? $session : null;

        return new PanelShellData(
            panelKey: $key,
            panelName: $panel->name(),
            homeUrl: $this->url->route("trama.{$key}.home"),
            pageTitle: $pageTitle,
            logoUrl: $logo === null
                ? null
                : $this->url->route("trama.{$key}.logo", ['version' => 'light', 'v' => $this->version($logo->light)]),
            darkLogoUrl: $logo?->dark === null
                ? null
                : $this->url->route("trama.{$key}.logo", ['version' => 'dark', 'v' => $this->version($logo->dark)]),
            logoHeight: $logo->height ?? '1.5rem',
            themeCss: $this->stylesheet->css($theme, $fontUrls),
            darkMode: $theme->darkMode(),
            stylesheetUrl: $this->assets->url('panel.css'),
            scriptUrls: [
                $this->assets->url('support.js'),
                $this->assets->url('panel.js'),
                $this->assets->url('trama.js'),
            ],
            userName: $session?->user->name,
            userEmail: $session?->user->email,
            logoutUrl: $session === null ? null : $this->url->route("trama.{$key}.logout"),
        );
    }

    /**
     * A file of the theme is kept by the browser for a long time, so its address
     * carries a version that changes when the file changes.
     */
    private function version(string $path): string
    {
        $file = $this->application->basePath($path);

        return is_file($file) ? substr((string) hash_file('xxh3', $file), 0, 12) : 'missing';
    }
}
