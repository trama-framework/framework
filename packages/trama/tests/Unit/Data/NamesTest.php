<?php

declare(strict_types=1);

use Trama\Data\Names;

it('writes a name the way most APIs do', function (string $name, string $expected): void {
    expect(Names::toSnakeCase($name))->toBe($expected);
})->with([
    ['name', 'name'],
    ['createdAt', 'created_at'],
    ['billingAddress.zipCode', 'billing_address.zip_code'],
    ['addressLine2', 'address_line2'],
    ['already_snake', 'already_snake'],
]);

it('writes the names of an object, and of what is inside it, the way the project does', function (): void {
    expect(Names::keysToCamelCase([
        'id' => '15',
        'created_at' => '2026-01-01',
        'billing_address' => ['zip_code' => '1000-100'],
        'order_items' => [['unit_price' => '4.50'], ['unit_price' => '8.90']],
        'tags' => ['snake_value', 'kept'],
    ]))->toBe([
        'id' => '15',
        'createdAt' => '2026-01-01',
        'billingAddress' => ['zipCode' => '1000-100'],
        'orderItems' => [['unitPrice' => '4.50'], ['unitPrice' => '8.90']],
        'tags' => ['snake_value', 'kept'],
    ]);
});
