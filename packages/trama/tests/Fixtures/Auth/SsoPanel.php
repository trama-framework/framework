<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Auth;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Pages\EmptyPage;

/** A panel whose login is made somewhere else. */
final class SsoPanel extends Panel
{
    public function path(): string
    {
        return '/sso';
    }

    public function middleware(): array
    {
        return [RequireSession::class];
    }

    public function authenticator(): string
    {
        return SsoAuthenticator::class;
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/', EmptyPage::class),
        ];
    }
}
