<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Menu\MenuFactory;
use Trama\Screen\Page\WelcomePage;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Pages\CustomerListPage;
use Trama\Tests\Fixtures\Pages\OpenPage;

/** A panel with two plugins that draw at the foot of the sidebar, and between them one that draws nothing there. */
final class SidebarPanel extends Panel
{
    public function path(): string
    {
        return '/sidebar';
    }

    public function authenticator(): string
    {
        return DemoAuthenticator::class;
    }

    public function plugins(): array
    {
        return [
            SidebarNotePlugin::class,
            NotingPlugin::class,
            SidebarSecondNotePlugin::class,
        ];
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/', WelcomePage::class),
            $route->page('/open', OpenPage::class),
            $route->page('/members', CustomerListPage::class)->middleware([RequireSession::class]),
        ];
    }

    public function menu(MenuFactory $menu): array
    {
        return [
            $menu->item('Open', OpenPage::class),
            $menu->item('Members', CustomerListPage::class),
        ];
    }
}
