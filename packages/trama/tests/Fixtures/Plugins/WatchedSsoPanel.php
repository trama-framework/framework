<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\SsoAuthenticator;
use Trama\Tests\Fixtures\Pages\EmptyPage;

/** A panel whose login is made somewhere else, with the debug plugin named. */
final class WatchedSsoPanel extends Panel
{
    public function path(): string
    {
        return '/watched-sso';
    }

    public function middleware(): array
    {
        return [RequireSession::class];
    }

    public function authenticator(): string
    {
        return SsoAuthenticator::class;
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
