<?php

declare(strict_types=1);

namespace Trama\Screen\Panel;

use Illuminate\Contracts\Routing\UrlGenerator;
use Trama\Instantiator;
use Trama\Screen\Assets\AssetFiles;
use Trama\Screen\Theme\ThemeStylesheet;

/**
 * Builds what the shell view needs for one panel and one page title.
 */
final readonly class PanelShell
{
    public function __construct(
        private Instantiator $instantiator,
        private UrlGenerator $url,
        private AssetFiles $assets,
        private ThemeStylesheet $stylesheet,
    ) {}

    public function data(Panel $panel, string $pageTitle): PanelShellData
    {
        $theme = $this->instantiator->make($panel->theme());
        $key = PanelRoutes::key($panel);

        $fontUrls = [];

        foreach (array_keys($theme->fontFiles()) as $index) {
            $fontUrls[] = $this->url->route("trama.{$key}.font", ['index' => $index]);
        }

        $logo = $theme->logo();

        return new PanelShellData(
            panelKey: $key,
            panelName: $panel->name(),
            homeUrl: $this->url->route("trama.{$key}.home"),
            pageTitle: $pageTitle,
            logoUrl: $logo === null ? null : $this->url->route("trama.{$key}.logo", ['version' => 'light']),
            darkLogoUrl: $logo?->dark === null ? null : $this->url->route("trama.{$key}.logo", ['version' => 'dark']),
            logoHeight: $logo->height ?? '1.5rem',
            themeCss: $this->stylesheet->css($theme, $fontUrls),
            darkMode: $theme->darkMode(),
            stylesheetUrl: $this->assets->url('panel.css'),
            scriptUrls: [
                $this->assets->url('support.js'),
                $this->assets->url('panel.js'),
            ],
        );
    }
}
