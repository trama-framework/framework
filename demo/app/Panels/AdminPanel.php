<?php

declare(strict_types=1);

namespace App\Panels;

use App\Auth\AdminAuthenticator;
use App\Customers\CustomerListPage;
use App\Customers\CustomerResource;
use App\Events\EventListPage;
use App\Events\EventResource;
use App\Plugins\SupportCodePlugin;
use App\Themes\DemoTheme;
use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Menu\MenuFactory;
use Trama\Screen\Page\WelcomePage;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;

final class AdminPanel extends Panel
{
    public function path(): string
    {
        return '/admin';
    }

    public function name(): string
    {
        return 'Trama Demo';
    }

    public function theme(): string
    {
        return DemoTheme::class;
    }

    public function authenticator(): string
    {
        return AdminAuthenticator::class;
    }

    public function middleware(): array
    {
        return [
            RequireSession::class,
        ];
    }

    public function plugins(): array
    {
        return [
            DebugPlugin::class,
            SupportCodePlugin::class,
        ];
    }

    public function resources(): array
    {
        return [
            CustomerResource::class,
            EventResource::class,
        ];
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/', WelcomePage::class),
        ];
    }

    public function menu(MenuFactory $menu): array
    {
        return [
            $menu->item('Customers', CustomerListPage::class)->icon(Icon::Users),
            $menu->item('Activity', EventListPage::class)->icon(Icon::Clock),
        ];
    }
}
