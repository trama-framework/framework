<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;

/** A second panel with a login, whose first page is at its own address. It has no menu. */
final class OfficePanel extends Panel
{
    public function path(): string
    {
        return '/office';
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
            $route->page('/', GroupListPage::class),
        ];
    }
}
