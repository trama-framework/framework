<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Guards\Mark;
use Trama\Tests\Fixtures\Guards\WritesItsPlace;

/**
 * A panel with one page on several routes, each guarded in its own way: one
 * open, one behind the login, and one whose middleware the router sorts.
 */
final class TwinPanel extends Panel
{
    public function path(): string
    {
        return '/twin';
    }

    public function authenticator(): string
    {
        return DemoAuthenticator::class;
    }

    public function middleware(): array
    {
        return [Mark::class.':panel'];
    }

    public function pages(RouteFactory $route): array
    {
        return [
            // The open one first: it is the one a block would be given by mistake.
            $route->page('/free', PickyPage::class),
            $route->page('/kept', PickyPage::class)->middleware([RequireSession::class]),
            $route->page('/sorted', PickyPage::class)->middleware([Mark::class.':before', WritesItsPlace::class, Mark::class.':after']),
        ];
    }
}
