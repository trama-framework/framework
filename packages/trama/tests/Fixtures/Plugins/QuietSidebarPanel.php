<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Screen\Menu\MenuFactory;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Pages\OpenPage;

/** A panel whose only plugin draws nothing at the foot of the sidebar. */
final class QuietSidebarPanel extends Panel
{
    public function path(): string
    {
        return '/quiet-sidebar';
    }

    public function plugins(): array
    {
        return [NotingPlugin::class];
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/open', OpenPage::class),
        ];
    }

    public function menu(MenuFactory $menu): array
    {
        return [
            $menu->item('Open', OpenPage::class),
        ];
    }
}
