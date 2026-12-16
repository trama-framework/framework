<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Page\WelcomePage;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Guards\Mark;
use Trama\Tests\Fixtures\Guards\OnlyWhoMayDelete;
use Trama\Tests\Fixtures\Pages\CustomerListPage;
use Trama\Tests\Fixtures\Pages\EmptyPage;
use Trama\Tests\Fixtures\Pages\GroupListPage;
use Trama\Tests\Fixtures\Pages\OpenPage;
use Trama\Tests\Fixtures\Pages\PickyPage;
use Trama\Tests\Fixtures\Pages\VipPage;

/** A panel that names plugins: one of a project, one that writes down what it is handed, and the debug plugin. */
final class WatchedPanel extends Panel
{
    public function path(): string
    {
        return '/watched';
    }

    public function authenticator(): string
    {
        return DemoAuthenticator::class;
    }

    public function middleware(): array
    {
        return [Mark::class.':panel'];
    }

    public function plugins(): array
    {
        return [
            SupportCodePlugin::class,
            NotingPlugin::class,
            DebugPlugin::class,
        ];
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/', WelcomePage::class),
            $route->page('/open', OpenPage::class),
            $route->page('/members', CustomerListPage::class)->middleware([RequireSession::class]),
            $route->page('/vip', VipPage::class)->middleware([OnlyWhoMayDelete::class, RequireSession::class]),
            $route->page('/moved', EmptyPage::class)->middleware([SendsToTheOpenPage::class, Mark::class.':after']),
            // Written after the limit, run before it: what answered cannot be told.
            $route->page('/crowded', PickyPage::class)->middleware(['throttle:60,1', SendsAwayFirst::class]),
            $route->page('/handed', HandedPage::class)->middleware([SendsWithAToken::class]),
            $route->page('/away', GroupListPage::class)->middleware([SendsToTheOpenPage::class, Mark::class.':after']),
        ];
    }
}
