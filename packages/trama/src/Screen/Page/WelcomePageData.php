<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;
use Trama\Screen\Menu\MenuViewData;
use Trama\Screen\Panel\PanelShellData;

/**
 * What the view of the welcome page receives. It carries no name of a class
 * or of a file of the project.
 *
 * @internal
 */
final readonly class WelcomePageData
{
    /**
     * @param  ?MenuViewData  $menu  null when the panel has nothing to navigate
     * @param  bool  $hasLogin  whether the panel has an authenticator, which says where a login leads
     * @param  ?string  $galleryUrl  null when the panel has no gallery: it has one in debug mode
     * @param  ?Htmlable  $footer  what the plugins of the panel show at the foot of the page, drawn when the shell gets there
     * @param  ?Htmlable  $sidebarFooter  what the plugins of the panel show at the foot of the sidebar, drawn when the shell gets there
     */
    public function __construct(
        public PanelShellData $shell,
        public ?MenuViewData $menu,
        public bool $hasLogin,
        public string $documentationUrl,
        public ?string $galleryUrl,
        public ?Htmlable $footer = null,
        public ?Htmlable $sidebarFooter = null,
    ) {}
}
