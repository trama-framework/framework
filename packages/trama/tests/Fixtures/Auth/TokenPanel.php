<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Auth;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Pages\EmptyPage;

/** A panel a person signs in to with a token. */
final class TokenPanel extends Panel
{
    public function path(): string
    {
        return '/token';
    }

    public function middleware(): array
    {
        return [RequireSession::class];
    }

    public function authenticator(): string
    {
        return TokenAuthenticator::class;
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/', EmptyPage::class),
        ];
    }
}
