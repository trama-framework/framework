<?php

declare(strict_types=1);

namespace App\Events;

use Trama\Screen\Resource\Resource;
use Trama\Screen\Resource\RouteFactory;

final class EventResource extends Resource
{
    public function source(): string
    {
        return EventSource::class;
    }

    public function routes(RouteFactory $route): array
    {
        return [
            $route->page('/activity', EventListPage::class),
        ];
    }
}
