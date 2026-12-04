<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Screen\Resource\Resource;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Data\CustomerSource;

/** A resource with a page of one record. */
final class RecordResource extends Resource
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function routes(RouteFactory $route): array
    {
        return [
            $route->page('/customers/{id}', CustomerListPage::class),
        ];
    }
}
