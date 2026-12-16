<?php

declare(strict_types=1);

namespace App\Customers;

use Trama\Screen\Resource\Resource;
use Trama\Screen\Resource\RouteFactory;

final class CustomerResource extends Resource
{
    public function source(): string
    {
        return CustomerSource::class;
    }

    public function routes(RouteFactory $route): array
    {
        return [
            $route->page('/customers', CustomerListPage::class),
            $route->page('/customers/{id}', CustomerPage::class),
        ];
    }
}
