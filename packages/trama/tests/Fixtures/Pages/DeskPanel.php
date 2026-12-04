<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;

/** A panel with pages and none at its own address: its authenticator says where a login leads. */
final class DeskPanel extends Panel
{
    public function path(): string
    {
        return '/desk';
    }

    public function middleware(): array
    {
        return [RequireSession::class];
    }

    public function authenticator(): string
    {
        return SplitAuthenticator::class;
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
        ];
    }
}
