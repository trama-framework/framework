<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\QueryAuthenticator;
use Trama\Tests\Fixtures\Pages\EmptyPage;

/** A panel whose login is made somewhere else, by an API that takes the code in a query, with the debug plugin named. */
final class WatchedQueryPanel extends Panel
{
    public function path(): string
    {
        return '/watched-query';
    }

    public function middleware(): array
    {
        return [RequireSession::class];
    }

    public function authenticator(): string
    {
        return QueryAuthenticator::class;
    }

    public function plugins(): array
    {
        return [NotingPlugin::class, DebugPlugin::class];
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/', EmptyPage::class),
        ];
    }
}
