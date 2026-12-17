<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\RowClick;

use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;

/** An open panel of looms: lists whose rows open a page or nothing, and the page of one loom, with two values in its address. */
final class LoomPanel extends Panel
{
    public function path(): string
    {
        return '/looms';
    }

    public function pages(RouteFactory $route): array
    {
        return [
            $route->page('/', LoomListPage::class),
            $route->page('/plain', PlainLoomListPage::class),
            $route->page('/wrong', WrongLoomListPage::class),
            $route->page('/about', AboutPage::class),
            $route->page('/linked', LinkedLoomListPage::class),
            $route->page('/{workshop}/{loom}', LoomPage::class),
        ];
    }
}
