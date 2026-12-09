<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Trama\Screen\Page\WelcomePage;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;

/** A panel with a login, whose pages are open to anybody: nobody needs to be signed in to see them. */
final class OpenLayoutPanel extends Panel
{
    public function authenticator(): string
    {
        return DemoAuthenticator::class;
    }

    public function path(): string
    {
        return '/open-layout';
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/', WelcomePage::class),
            $route->page('/any', ConfiguredLayoutPage::class),
        ];
    }
}
