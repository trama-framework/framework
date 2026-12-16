<?php

declare(strict_types=1);

use Trama\Data\Meta;
use Trama\Data\Payload;
use Trama\Data\PayloadException;
use Trama\Data\Ref;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerBillingAddress;
use Trama\Tests\Fixtures\Data\OrderStatus;

function customerPayload(array $changes = []): Payload
{
    return new Payload([
        'id' => '15',
        'name' => 'Maria Souza',
        'email' => 'maria@example.com',
        'blocked' => false,
        'billingAddress' => ['zipCode' => '1310-100', 'street' => '10 Market Street', 'city' => 'Lisbon'],
        'group' => ['id' => '3', 'label' => 'Wholesale'],
        'createdAt' => '2026-11-23T18:00:00Z',
        ...$changes,
    ], new Meta('7', ['update' => true, 'delete' => false]));
}

it('builds a model, attribute by attribute', function (): void {
    $payload = customerPayload();
    $address = $payload->nested('billingAddress');

    $customer = new Customer(
        id: $payload->string('id'),
        name: $payload->string('name'),
        email: $payload->string('email'),
        blocked: $payload->bool('blocked'),
        billingAddress: new CustomerBillingAddress(
            zipCode: $address->string('zipCode'),
            street: $address->string('street'),
            city: $address->string('city'),
        ),
        group: $payload->nullableRef('group'),
        createdAt: $payload->dateTime('createdAt'),
        meta: $payload->meta(),
    );

    expect($customer->id)->toBe('15')
        ->and($customer->blocked)->toBeFalse()
        ->and($customer->billingAddress->city)->toBe('Lisbon')
        ->and($customer->group)->toEqual(new Ref('3', 'Wholesale'))
        ->and($customer->createdAt->format('Y-m-d H:i e'))->toBe('2026-11-23 18:00 UTC')
        ->and($customer->meta->version)->toBe('7');
});

it('reads each type', function (): void {
    $payload = new Payload(['quantity' => 3, 'price' => 12.5, 'round' => 10, 'status' => 'paid', 'active' => true]);

    expect($payload->int('quantity'))->toBe(3)
        ->and($payload->float('price'))->toBe(12.5)
        ->and($payload->float('round'))->toBe(10.0)
        ->and($payload->bool('active'))->toBeTrue()
        ->and($payload->enum('status', OrderStatus::class))->toBe(OrderStatus::Paid);
});

it('reads a numeric id as text', function (): void {
    expect((new Payload(['id' => 15]))->string('id'))->toBe('15');
});

it('reads a list of objects through a function', function (): void {
    $payload = new Payload(['items' => [
        ['product' => 'Thread', 'quantity' => 2],
        ['product' => 'Shuttle', 'quantity' => 1],
    ]]);

    $items = $payload->array('items', fn (Payload $item): string => $item->int('quantity').' x '.$item->string('product'));

    expect($items)->toBe(['2 x Thread', '1 x Shuttle'])
        ->and((new Payload(['items' => []]))->array('items', fn (Payload $item): string => ''))->toBe([]);
});

it('answers null from a nullable reader when the attribute is null or absent', function (): void {
    $payload = customerPayload(['group' => null]);

    expect($payload->nullableRef('group'))->toBeNull()
        ->and($payload->nullableString('nickname'))->toBeNull()
        ->and($payload->nullableInt('age'))->toBeNull()
        ->and($payload->nullableFloat('balance'))->toBeNull()
        ->and($payload->nullableBool('vip'))->toBeNull()
        ->and($payload->nullableDateTime('deletedAt'))->toBeNull()
        ->and($payload->nullableEnum('status', OrderStatus::class))->toBeNull()
        ->and($payload->nullableNested('shippingAddress'))->toBeNull();
});

it('refuses an attribute that is missing, and names it', function (string $reader, string $message): void {
    $payload = customerPayload(['group' => null]);

    expect(fn () => match ($reader) {
        'string' => $payload->string('nickname'),
        'ref' => $payload->ref('group'),
        'nested' => $payload->nested('billingAddress')->string('country'),
        'array' => $payload->array('orders', fn (Payload $order): string => ''),
    })->toThrow(PayloadException::class, $message);
})->with([
    ['string', 'The attribute [nickname] is missing from the payload.'],
    ['ref', 'The attribute [group] is missing from the payload.'],
    ['nested', 'The attribute [billingAddress.country] is missing from the payload.'],
    ['array', 'The attribute [orders] is missing from the payload.'],
]);

it('refuses an attribute of another type, and says what it found', function (Closure $read, string $message): void {
    $payload = new Payload([
        'name' => ['first' => 'Maria'],
        'blocked' => 'no',
        'quantity' => '3',
        'price' => 'free',
        'status' => 'lost',
        'createdAt' => 'yesterday at some point',
        'group' => 'Wholesale',
        'items' => [['quantity' => 'two'], 'loose'],
        'tags' => ['a' => 1],
    ]);

    expect(fn () => $read($payload))->toThrow(PayloadException::class, $message);
})->with([
    [fn (Payload $p) => $p->string('name'), 'The attribute [name] of the payload should be a string, and it is an object.'],
    [fn (Payload $p) => $p->bool('blocked'), 'The attribute [blocked] of the payload should be a boolean, and it is the string "no".'],
    [fn (Payload $p) => $p->int('quantity'), 'The attribute [quantity] of the payload should be an integer, and it is the string "3".'],
    [fn (Payload $p) => $p->float('price'), 'The attribute [price] of the payload should be a number, and it is the string "free".'],
    [fn (Payload $p) => $p->enum('status', OrderStatus::class), 'The attribute [status] of the payload should be one of pending, paid, cancelled, and it is the string "lost".'],
    [fn (Payload $p) => $p->dateTime('createdAt'), 'The attribute [createdAt] of the payload should be a date and time, and it is the string "yesterday at some point".'],
    [fn (Payload $p) => $p->ref('group'), 'The attribute [group] of the payload should be an object, and it is the string "Wholesale".'],
    [fn (Payload $p) => $p->array('items', fn (Payload $i) => $i->int('quantity')), 'The attribute [items.0.quantity] of the payload should be an integer, and it is the string "two".'],
    [fn (Payload $p) => $p->array('tags', fn (Payload $i) => ''), 'The attribute [tags] of the payload should be a list, and it is an object.'],
]);

it('has an empty meta when the API sent none', function (): void {
    $meta = (new Payload(['id' => '1']))->meta();

    expect($meta->version)->toBeNull()->and($meta->can('update'))->toBeFalse();
});

// Dates: an instant in the time zone of the application, and a day that nothing converts

afterEach(function (): void {
    date_default_timezone_set('UTC');
});

it('answers an instant in the time zone of the application: the same instant, with another offset', function (string $written): void {
    date_default_timezone_set('America/Sao_Paulo');

    $read = (new Payload(['createdAt' => $written]))->dateTime('createdAt');

    expect($read->format('Y-m-d H:i P'))->toBe('2026-12-14 07:45 -03:00')
        ->and($read->getTimezone()->getName())->toBe('America/Sao_Paulo')
        ->and($read->getTimestamp())->toBe((new DateTimeImmutable($written))->getTimestamp());
})->with([
    'written in UTC' => ['2026-12-14T10:45:00Z'],
    'written with an offset ahead' => ['2026-12-14T19:45:00+09:00'],
    'written with an offset behind' => ['2026-12-14T02:45:00-08:00'],
]);

it('moves the day of an instant with its hour, when the time zone of the application says another day', function (): void {
    date_default_timezone_set('America/Sao_Paulo');

    expect((new Payload(['createdAt' => '2026-12-14T01:30:00Z']))->dateTime('createdAt')->format('Y-m-d H:i'))->toBe('2026-12-13 22:30');
});

it('reads a day and converts nothing: the day written, at midnight, whatever the time zone of the application', function (string $zone): void {
    date_default_timezone_set($zone);

    $payload = new Payload(['dueDate' => '2026-12-14', 'late' => '2026-12-14T23:30:00-03:00', 'early' => '2026-12-14T00:30:00+09:00', 'utc' => '2026-12-14T23:30:00Z']);

    expect($payload->date('dueDate')->format('Y-m-d H:i:s'))->toBe('2026-12-14 00:00:00')
        ->and($payload->date('late')->format('Y-m-d H:i:s P'))->toBe('2026-12-14 00:00:00 -03:00')
        ->and($payload->date('early')->format('Y-m-d H:i:s P'))->toBe('2026-12-14 00:00:00 +09:00')
        ->and($payload->date('utc')->format('Y-m-d H:i:s P'))->toBe('2026-12-14 00:00:00 +00:00');
})->with(['UTC', 'America/Sao_Paulo', 'Asia/Tokyo', 'Pacific/Kiritimati']);

it('accepts a day or an instant that is null or absent in the readers that start with nullable, and refuses it in the others', function (): void {
    $payload = new Payload(['dueDate' => null]);

    expect($payload->nullableDate('dueDate'))->toBeNull()
        ->and($payload->nullableDate('absent'))->toBeNull()
        ->and($payload->nullableDateTime('dueDate'))->toBeNull()
        ->and(fn () => $payload->date('dueDate'))->toThrow(PayloadException::class, 'The attribute [dueDate] is missing from the payload.')
        ->and(fn () => $payload->dateTime('absent'))->toThrow(PayloadException::class, 'The attribute [absent] is missing from the payload.');
});

it('refuses what is not a date, naming the attribute', function (): void {
    $payload = new Payload(['dueDate' => 'soon', 'createdAt' => 20261214, 'empty' => '']);

    expect(fn () => $payload->date('dueDate'))->toThrow(PayloadException::class, 'The attribute [dueDate] of the payload should be a date, and it is the string "soon".')
        ->and(fn () => $payload->date('createdAt'))->toThrow(PayloadException::class, 'The attribute [createdAt] of the payload should be a date, and it is the integer 20261214.')
        ->and(fn () => $payload->date('empty'))->toThrow(PayloadException::class, 'The attribute [empty] of the payload should be a date, and it is the string "".')
        ->and(fn () => $payload->dateTime('dueDate'))->toThrow(PayloadException::class, 'The attribute [dueDate] of the payload should be a date and time, and it is the string "soon".');
});
