<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Guards\OnlyWhoMayDelete;
use Trama\Tests\Fixtures\Plugins\NotingPlugin;

/** A panel of pages that place blocks in columns and sections, load blocks apart, and have blocks that fail. */
final class LayoutPanel extends Panel
{
    public function path(): string
    {
        return '/layout';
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
            $route->page('/flat', FlatPage::class),
            $route->page('/wrapped', WrappedPage::class),
            $route->page('/three', ThreeBlocksPage::class),
            $route->page('/any', ConfiguredLayoutPage::class),
            // The same page on a route of its own, with a middleware that refuses whoever may not delete.
            $route->page('/guarded', ConfiguredLayoutPage::class)->middleware([OnlyWhoMayDelete::class]),
        ];
    }
}
