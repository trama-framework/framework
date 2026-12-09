<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Menu\MenuFactory;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Configured\SizedPage;
use Trama\Tests\Fixtures\Displays\CustomerCardPage;
use Trama\Tests\Fixtures\Filters\ShopChosenPage;
use Trama\Tests\Fixtures\Filters\ShopFilteredPage;
use Trama\Tests\Fixtures\Icons\AcmeIcon;
use Trama\Tests\Fixtures\Layout\ShopLazyPage;
use Trama\Tests\Fixtures\Layout\ShopSectionPage;

/** A panel with a resource, a page of no resource and a menu. */
final class ShopPanel extends Panel
{
    public function path(): string
    {
        return '/shop';
    }

    public function middleware(): array
    {
        return [RequireSession::class];
    }

    public function authenticator(): string
    {
        return DemoAuthenticator::class;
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
            $route->page('/filtered', ShopFilteredPage::class),
            $route->page('/chosen', ShopChosenPage::class),
            $route->page('/card', CustomerCardPage::class),
            $route->page('/section', ShopSectionPage::class),
            $route->page('/lazy', ShopLazyPage::class),
            $route->page('/sized', SizedPage::class),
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
