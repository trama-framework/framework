<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Plugins\NotingPlugin;

/** A panel of lists with filters: one that opens whole, one with an option that comes selected, and both on one page. */
final class FilteredPanel extends Panel
{
    public function path(): string
    {
        return '/filtered';
    }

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
        return [NotingPlugin::class, DebugPlugin::class];
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/whole', WholeListPage::class),
            $route->page('/blocked', BlockedFirstPage::class),
            $route->page('/both', TwoFilteredPage::class),
            $route->page('/switched', SwitchedPage::class),
            $route->page('/hidden', HiddenNamePage::class),
        ];
    }
}
