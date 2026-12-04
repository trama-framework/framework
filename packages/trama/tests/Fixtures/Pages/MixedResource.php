<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Resource\Resource;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Data\GroupSource;
use Trama\Tests\Fixtures\Guards\Mark;
use Trama\Tests\Fixtures\Guards\OnlyWhoMayDelete;

/** A resource with middleware of its own, and a route with more. */
final class MixedResource extends Resource
{
    public function source(): string
    {
        return GroupSource::class;
    }

    public function middleware(): array
    {
        return [Mark::class.':resource'];
    }

    public function routes(RouteFactory $route): array
    {
        return [
            $route->page('/vip', VipPage::class)
                // The guard of the project is written before RequireSession, on purpose:
                // the order does not change who it sees.
                ->middleware([Mark::class.':route', OnlyWhoMayDelete::class])
                ->middleware([RequireSession::class]),
        ];
    }
}
