<?php

declare(strict_types=1);

namespace Trama\Screen\Panel;

/**
 * What the welcome page of a panel receives: the page a panel shows while it
 * has no pages and the application is in debug mode.
 *
 * @internal
 */
final readonly class WelcomeData
{
    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string  $themeClass
     */
    public function __construct(
        public PanelShellData $shell,
        public string $panelClass,
        public string $panelPath,
        public string $themeClass,
        public string $version,
        public string $documentationUrl,
        public string $galleryUrl,
        public string $repositoryUrl,
    ) {}
}
