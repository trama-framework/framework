<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Trama\Data\Api\Api;
use Trama\Data\Api\ApiContract;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\ConflictException;
use Trama\Data\Api\ForbiddenException;
use Trama\Data\Api\NotFoundException;
use Trama\Data\Api\TramaApiContract;
use Trama\Data\Api\UnauthenticatedException;
use Trama\Data\Api\ValidationException;
use Trama\Data\Criteria;
use Trama\Data\Environment;
use Trama\Data\Session;
use Trama\Data\SortDirection;
use Trama\Data\User;
use Trama\Tests\Fixtures\Data\DemoApi;

/*
 * The Api tool against the demo API that runs next to the tests. What that API
 * cannot be made to answer on a read (403, 409, 422, 500) is faked.
 */

function api(?Session $session = null, ?ApiContract $contract = null): Api
{
    return new Api(
        app(Factory::class),
        app(Translator::class),
        $contract ?? app(TramaApiContract::class),
        $session ?? DemoApi::signIn(DemoApi::EVERYTHING),
    );
}

function nobody(): Session
{
    return new Session('not-a-token', new DateTimeImmutable, new User('0', 'Nobody', 'nobody@example.com'), []);
}

it('gets one record', function (): void {
    $record = api()->getOne('/customers/1');

    expect($record->attributes['name'])->toBe('Ada Lovelace')
        ->and($record->attributes['billing_address']['city'])->toBe('Lisbon')
        ->and($record->attributes)->not->toHaveKey('_meta')
        ->and($record->version)->toBe('1')
        ->and($record->can)->toBe(['update' => true, 'delete' => true]);
});

it('says what a person with fewer scopes may do', function (): void {
    $record = api(DemoApi::signIn(DemoApi::READ_ONLY))->getOne('/customers/1');

    expect($record->can)->toBe(['update' => false, 'delete' => false]);
});

it('gets a page of a list, filtered and sorted', function (): void {
    $list = api()->getPaginated('/customers', new Criteria(
        filters: ['blocked' => false, 'city' => 'lis'],
        orderBy: 'name',
        orderDir: SortDirection::Descending,
        page: 2,
        pageSize: 3,
    ));

    $names = array_map(fn ($record) => $record->attributes['name'], $list->items);
    $sorted = $names;
    rsort($sorted);

    expect($list->items)->toHaveCount(3)
        ->and($names)->toBe($sorted)
        ->and($list->pagination?->page)->toBe(2)
        ->and($list->pagination?->pageSize)->toBe(3)
        ->and($list->pagination?->total)->toBe(7)
        ->and($list->pagination?->totalPages)->toBe(3)
        ->and($list->can)->toBe(['create' => true]);
});

it('gets the page size of the API when none is asked for', function (): void {
    $list = api()->getPaginated('/customers', new Criteria);

    expect($list->items)->toHaveCount(25)->and($list->pagination?->total)->toBe(64);
});

it('gets a list that has no pages', function (): void {
    $list = api()->getCollection('/groups');

    expect(array_map(fn ($record) => $record->attributes['label'], $list->items))->toBe(['Retail', 'Wholesale', 'Workshop'])
        ->and($list->pagination)->toBeNull();
});

it('throws the exception of each status, with the message of the API', function (): void {
    expect(fn () => api(nobody())->getOne('/customers/1'))
        ->toThrow(UnauthenticatedException::class, 'Your session has expired. Sign in again.')
        ->and(fn () => api()->getOne('/customers/9999'))
        ->toThrow(NotFoundException::class, 'This customer does not exist.')
        ->and(fn () => api()->getPaginated('/customers', new Criteria(orderBy: 'shoe_size')))
        ->toThrow(ApiException::class, 'This list cannot be sorted by [shoe_size].');
});

it('throws the exception of a status the demo API does not answer on a read', function (int $status, string $exception): void {
    Http::fake(['*' => Http::response(['detail' => 'The API said no.', 'errors' => ['email' => ['Not this one.']]], $status)]);

    try {
        api(nobody())->getOne('/customers/1');
    } catch (ApiException $thrown) {
        expect($thrown)->toBeInstanceOf($exception)
            ->and($thrown->status)->toBe($status)
            ->and($thrown->error->message)->toBe('The API said no.')
            ->and($thrown->error->fields)->toBe(['email' => ['Not this one.']]);

        return;
    }

    $this->fail('Nothing was thrown.');
})->with([
    [403, ForbiddenException::class],
    [409, ConflictException::class],
    [422, ValidationException::class],
    [500, ApiException::class],
]);

it('has a message of its own when the API gives none', function (): void {
    Http::fake(['*' => Http::response('<html>Bad gateway</html>', 502)]);

    expect(fn () => api(nobody())->getOne('/customers/1'))
        ->toThrow(ApiException::class, 'Something went wrong on the service. Try again in a moment.');
});

it('throws when the API does not answer at all', function (): void {
    $nowhere = new class(new Environment) extends TramaApiContract
    {
        public function baseUrl(): string
        {
            return 'http://127.0.0.1:1';
        }

        public function timeoutInSeconds(): int
        {
            return 1;
        }
    };

    try {
        api(nobody(), $nowhere)->getOne('/customers/1');
    } catch (ApiException $thrown) {
        expect($thrown->status)->toBe(0)
            ->and($thrown->getMessage())->toBe('The service did not answer. Try again in a moment.');

        return;
    }

    $this->fail('Nothing was thrown.');
});

it('never repeats a call that failed', function (): void {
    Http::fake(['*' => Http::response(['detail' => 'Down.'], 503)]);

    try {
        api(nobody())->getOne('/customers/1');
    } catch (ApiException) {
        // Expected.
    }

    Http::assertSentCount(1);
});

it('names the variable that says where the API is, when it is not set', function (): void {
    $elsewhere = new class(new Environment) extends TramaApiContract
    {
        public function baseUrl(): string
        {
            return $this->environment->string('BILLING_API_URL');
        }
    };

    expect(fn () => api(nobody(), $elsewhere)->getOne('/invoices/1'))
        ->toThrow(RuntimeException::class, 'The environment variable [BILLING_API_URL] is not set.');
});
