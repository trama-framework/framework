<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Menu\MenuFactory;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Icons\AcmeIcon;
use Trama\Tests\Fixtures\Pages\CustomerListPage;
use Trama\Tests\Fixtures\Pages\CustomerResource;
use Trama\Tests\Fixtures\Pages\EmptyPage;
use Trama\Tests\Fixtures\Pages\GroupListPage;

/**
 * What ShopPanel declares, with the debug plugin named: the same pages, to
 * measure what the plugin costs. It needs path().
 */
trait ShopWithTheDebugPlugin
{
    public function middleware(): array
    {
        return [RequireSession::class];
    }

    public function authenticator(): string
    {
        return DemoAuthenticator::class;
    }

    public function plugins(): array
    {
        return [
            DebugPlugin::class,
        ];
    }

    public function resources(): array
    {
        return [
            CustomerResource::class,
        ];
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/reports/groups', GroupListPage::class),
            $route->page('/empty', EmptyPage::class),
        ];
    }

    public function menu(MenuFactory $menu): array
    {
        return [
            $menu->item('Customers', CustomerListPage::class)->icon(Icon::Users),
            $menu->group('Reports', [
                $menu->item('Groups', GroupListPage::class)->icon(AcmeIcon::Loom),
            ]),
        ];
    }
}
