<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Actions;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;

/** A panel whose pages have actions, in the rows of a table and in a block of actions, and a page opened over a list. */
final class ActionsPanel extends Panel
{
    public function path(): string
    {
        return '/actions';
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
            $route->page('/any', ActionsPage::class),
            $route->page('/customers/{id}', OneCustomerPage::class),
        ];
    }
}
