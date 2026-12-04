<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Page\WelcomePage;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Guards\Mark;

/**
 * A panel with a login where each page says what guards it: some are open,
 * one asks for a session, one asks for more.
 */
final class MixedPanel extends Panel
{
    public function path(): string
    {
        return '/mixed';
    }

    public function authenticator(): string
    {
        return DemoAuthenticator::class;
    }

    public function middleware(): array
    {
        return [Mark::class.':panel'];
    }

    public function resources(): array
    {
        return [
            MixedResource::class,
        ];
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/', WelcomePage::class),
            $route->page('/open', OpenPage::class),
            $route->page('/open-table', OpenTablePage::class),
            $route->page('/members', CustomerListPage::class)->middleware([RequireSession::class]),
            $route->page('/picky', PickyPage::class),
            $route->page('/limited', LimitedPage::class)->middleware(['throttle:2,1']),
            $route->page('/refused', RefusedPage::class),
            $route->page('/refused-behind-login', RefusedBehindLoginPage::class)->middleware([RequireSession::class]),
        ];
    }
}
