<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Displays;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Guards\OnlyWhoMayDelete;
use Trama\Tests\Fixtures\Plugins\NotingPlugin;

/** A panel of pages with displays. No page has a record of its own: each display says its own. */
final class DisplaysPanel extends Panel
{
    public function path(): string
    {
        return '/displays';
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
            $route->page('/card', CustomerCardPage::class),
            $route->page('/missing', MissingValuesPage::class),
            $route->page('/no-record', NoRecordPage::class),
            $route->page('/not-values', NotValuesPage::class),
            $route->page('/mixed', MixedPage::class),
            $route->page('/guarded', CustomerCardPage::class)->middleware([OnlyWhoMayDelete::class]),
        ];
    }
}
