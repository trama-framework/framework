<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\ConflictException;
use Trama\Data\Api\ForbiddenException;
use Trama\Data\Api\NotFoundException;
use Trama\Data\Api\ValidationException;
use Trama\Data\ApiSource;
use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\FormData;
use Trama\Data\Meta;
use Trama\Data\ModelCollection;
use Trama\Data\Payload;
use Trama\Data\Source;
use Trama\Data\SourceException;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\Data\Group;

/*
 * Writing, in the Api tool and in a source, against the demo API that runs
 * next to the tests. Its records are put back after each test. What that API
 * cannot be made to answer (403, 500, no answer) is faked.
 */

afterEach(function (): void {
    Http::swap(new Factory);
    DemoApi::reset();
});

/** The context of a write: the values of a form and, for a record, the record. */
function writing(array $values, ?Customer $customer = null): DataContext
{
    return new DataContext(null, $customer, formData: new FormData($values));
}

function customer(string $id = '2'): Customer
{
    return (new CustomerSource(apis()))->find(new DataContext(null), $id, new Criteria);
}

it('posts a body and reads the record the API created', function (): void {
    $record = api()->post('/customers', ['name' => 'Grace Hopper', 'email' => 'a.new.customer@example.com']);

    expect($record->attributes['name'])->toBe('Grace Hopper')
        ->and($record->attributes['id'])->toBeString()
        ->and($record->version)->toBe('1');
});

it('puts a body with the version of the record in If-Match, between quotes, and reads the record as it is now', function (): void {
    $sent = [];
    Http::globalRequestMiddleware(function ($request) use (&$sent) {
        $sent[] = [$request->getMethod(), $request->getHeaderLine('If-Match'), $request->getHeaderLine('Content-Type'), (string) $request->getBody()];

        return $request;
    });

    $record = api()->put('/customers/2', ['name' => 'Renamed'], '1');

    expect($record->attributes['name'])->toBe('Renamed')
        ->and($record->version)->toBe('2')
        ->and(array_last($sent))->toBe(['PUT', '"1"', 'application/json', '{"name":"Renamed"}']);
});

it('sends no If-Match for a record with no version, and the last write wins', function (): void {
    Http::fake(['*' => Http::response(['id' => '2', 'name' => 'Renamed'])]);

    api(nobody())->put('/customers/2', ['name' => 'Renamed']);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT' && ! $request->hasHeader('If-Match'));
});

it('deletes, and reads nothing of the answer', function (): void {
    $created = api()->post('/customers', ['name' => 'Grace Hopper', 'email' => 'a.new.customer@example.com']);
    $id = $created->attributes['id'];

    api()->delete("/customers/{$id}", $created->version);

    expect(fn () => api()->getOne("/customers/{$id}"))->toThrow(NotFoundException::class);
});

it('throws a validation with the messages of each field, a record that is not there and a conflict, each with the message of the API', function (): void {
    try {
        api()->put('/customers/2', ['email' => 'not an email', 'name' => '']);
        $this->fail('Nothing was thrown.');
    } catch (ValidationException $invalid) {
        expect($invalid->status)->toBe(422)
            ->and($invalid->error->fields)->toBe(['name' => ['Enter the name of the customer.'], 'email' => ['Enter a valid email address.']]);
    }

    expect(fn () => api()->put('/customers/9999', ['name' => 'Nobody']))
        ->toThrow(NotFoundException::class, 'This customer does not exist.')
        ->and(fn () => api()->put('/customers/2', ['name' => 'Renamed'], '41'))
        ->toThrow(ConflictException::class)
        ->and(fn () => api()->delete('/customers/2', '41'))
        ->toThrow(ConflictException::class);
});

it('throws a refusal and the generic exception of a write', function (int $status, string $exception): void {
    Http::fake(['*' => Http::response(['detail' => 'The API said no.'], $status)]);

    expect(fn () => api(nobody())->post('/customers', ['name' => 'Grace']))->toThrow($exception, 'The API said no.');
})->with([
    [403, ForbiddenException::class],
    [500, ApiException::class],
]);

it('never tries a write again, whatever failed', function (int $status): void {
    Sleep::fake();
    $calls = 0;
    Http::fake(function () use (&$calls, $status) {
        $calls++;

        return Http::response(['detail' => 'Not now.'], $status, ['Retry-After' => '0']);
    });

    foreach (['post', 'put', 'patch'] as $write) {
        expect(fn () => api(nobody())->{$write}('/customers/2', ['name' => 'Grace']))->toThrow(ApiException::class);
    }

    expect(fn () => api(nobody())->delete('/customers/2'))->toThrow(ApiException::class)
        ->and($calls)->toBe(4);

    Sleep::assertNeverSlept();
})->with([429, 502, 503, 504]);

it('never tries again a write the API did not answer', function (): void {
    Sleep::fake();
    $calls = 0;
    Http::fake(function () use (&$calls): never {
        $calls++;

        throw new ConnectionException('Connection refused');
    });

    try {
        api(nobody())->post('/customers', ['name' => 'Grace']);
        $this->fail('Nothing was thrown.');
    } catch (ApiException $failed) {
        expect($failed->status)->toBe(0);
    }

    expect($calls)->toBe(1);
    Sleep::assertNeverSlept();
});

it('notes a write in the record with its method and nothing of its body', function (): void {
    $recording = aRecording();

    api(recording: $recording)->put('/customers/2', ['name' => 'A name nobody else reads'], '1');

    $call = $recording->record([])->apiCalls[0];

    expect($call->method)->toBe('PUT')
        ->and($call->path)->toBe('/customers/2')
        ->and($call->status)->toBe(200)
        ->and($call->tries)->toBe(1)
        ->and($call->sentHeaders)->toHaveKey('Content-Type')
        ->and(json_encode($call))->not->toContain('A name nobody else reads');
});

it('creates a record through a source, the names of the form sent as the API writes them', function (): void {
    $customer = (new CustomerSource(apis()))->create(writing([
        'name' => 'Grace Hopper',
        'email' => 'a.new.customer@example.com',
        'billingAddress' => ['zipCode' => '1000-200', 'city' => 'Porto'],
    ]));

    expect($customer)->toBeInstanceOf(Customer::class)
        ->and($customer->name)->toBe('Grace Hopper')
        ->and($customer->billingAddress->zipCode)->toBe('1000-200')
        ->and($customer->billingAddress->city)->toBe('Porto');
});

it('updates the record of the context through a source, with its version, and answers it as it is now', function (): void {
    $source = new CustomerSource(apis());
    $before = customer();

    $after = $source->update(writing(['name' => 'Renamed'], $before));

    expect($after->name)->toBe('Renamed')
        ->and($after->email)->toBe($before->email)
        ->and($after->meta->version)->toBe('2')
        // The record that was read is old now: the API refuses a write over it.
        ->and(fn () => $source->update(writing(['name' => 'Again'], $before)))->toThrow(ConflictException::class);
});

it('deletes the record of the context through a source', function (): void {
    $source = new CustomerSource(apis());
    $created = $source->create(writing(['name' => 'Grace Hopper', 'email' => 'a.new.customer@example.com']));

    $source->delete(new DataContext(null, $created));

    expect(fn () => $source->find(new DataContext(null), $created->id, new Criteria))->toThrow(NotFoundException::class);
});

it('gives the messages of a validation under the names the project uses', function (): void {
    try {
        (new CustomerSource(apis()))->update(writing(['billingAddress' => ['zipCode' => 'nowhere']], customer()));
        $this->fail('Nothing was thrown.');
    } catch (ValidationException $invalid) {
        expect($invalid->error->fields)->toBe(['billingAddress.zipCode' => ['Write the zip code as 1234-567.']])
            ->and($invalid->error->message)->not->toBe('');
    }
});

it('shapes what is sent with data(), and leaves the values of the context as they were', function (): void {
    $source = new class(apis()) extends ApiSource
    {
        protected function path(DataContext $context, ?Criteria $criteria): ?string
        {
            return '/customers';
        }

        protected function data(DataContext $context): DataContext
        {
            return $context->formData(fn (DataContext $context): FormData => $context->formData->with('name', mb_strtoupper($context->formData->string('name'))));
        }

        protected function toModel(Payload $payload): Group
        {
            return new Group($payload->string('id'), $payload->string('name'), $payload->meta());
        }
    };

    $context = new DataContext(null, customer(), formData: new FormData(['name' => 'renamed']));

    expect($source->update($context)->label)->toBe('RENAMED')
        ->and($context->formData->string('name'))->toBe('renamed');
});

it('refuses a write that has no record or no values before the API is asked', function (): void {
    $source = new CustomerSource(apis());
    Http::fake();

    expect(fn () => $source->update(new DataContext(null, formData: new FormData(['name' => 'Ada']))))
        ->toThrow(SourceException::class, CustomerSource::class.' was asked to update() with no record: $context->model is null. In the method of a submit it is the record of the form, written with ->record(). Nothing was asked of the API.')
        ->and(fn () => $source->delete(new DataContext(null)))
        ->toThrow(SourceException::class, CustomerSource::class.' was asked to delete() with no record: $context->model is null.')
        ->and(fn () => $source->create(new DataContext(null)))
        ->toThrow(SourceException::class, CustomerSource::class.' was asked to create() with no values of a form: $context->formData is null. It holds them in the method of a submit. Nothing was asked of the API.');

    Http::assertNothingSent();
});

it('refuses a write on a source written by hand that does not have it', function (): void {
    $source = new class extends Source
    {
        public function list(DataContext $context, Criteria $criteria): ModelCollection
        {
            return new ModelCollection([], null, []);
        }

        public function find(DataContext $context, string $id, Criteria $criteria): Group
        {
            return new Group($id, 'Retail', new Meta);
        }
    };

    expect(fn () => $source->update(new DataContext(null)))
        ->toThrow(SourceException::class, 'does not write: it has no update(). A source over an API extends ApiSource, which has it ready; a source written by hand overrides update(DataContext $context).');
});
