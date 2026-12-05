<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;

/** A panel of lists: one in numbered pages, one by cursor, and pages with more than one table. */
final class TablesPanel extends Panel
{
    public function path(): string
    {
        return '/tables';
    }

    public function middleware(): array
    {
        return [RequireSession::class];
    }

    public function authenticator(): string
    {
        return DemoAuthenticator::class;
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/customers', CustomerListPage::class),
            $route->page('/activity', EventListPage::class),
            $route->page('/both', TwoTablesPage::class),
            $route->page('/twins', TwinTablesPage::class),
            $route->page('/first-and-twin', FirstAndTwinPage::class),
        ];
    }
}
