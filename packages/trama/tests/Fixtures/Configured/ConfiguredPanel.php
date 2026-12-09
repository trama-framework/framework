<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Plugins\NotingPlugin;

/** A panel of tables that say their choices in config(), and of selects whose options come from a source. */
final class ConfiguredPanel extends Panel
{
    public function path(): string
    {
        return '/configured';
    }

    public function middleware(): array
    {
        return [RequireSession::class];
    }

    public function authenticator(): string
    {
        return DemoAuthenticator::class;
    }

    public function plugins(): array
    {
        return [NotingPlugin::class, DebugPlugin::class];
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/grouped', GroupedPage::class),
            $route->page('/changing', ChangingPage::class),
            $route->page('/short', ShortPage::class),
            $route->page('/old-size', OldSizePage::class),
            $route->page('/two-grouped', TwoGroupedPage::class),
            $route->page('/any', AnyTablePage::class),
            $route->page('/sized', SizedPage::class),
        ];
    }
}
