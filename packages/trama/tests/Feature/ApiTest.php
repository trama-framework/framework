<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Trama\Data\Api\Api;
use Trama\Data\Api\ApiConfig;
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
use Trama\Record\Recording;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Tests\Fixtures\Data\DemoApi;

/*
 * The Api tool against the demo API that runs next to the tests. What that API
 * cannot be made to answer on a read (403, 409, 422, 500) is faked.
 */

function api(?Session $session = null, ?ApiContract $contract = null, ?Recording $recording = null): Api
{
    return new Api(
        app(Factory::class),
        app(Translator::class),
        $contract ??= app(TramaApiContract::class),
        $contract->config(new ApiConfig),
        $session ?? DemoApi::signIn(DemoApi::EVERYTHING),
        $recording ?? aRecording(),
        'Acme\\CustomerSource',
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

        public function config(ApiConfig $config): ApiConfig
        {
            $config->request->timeout(1);

            return $config;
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

it('tries a read again when the failure may pass', function (int $status): void {
    Sleep::fake();
    Http::fake(['*' => Http::sequence()
        ->push(['detail' => 'Down.'], $status)
        ->push(['id' => 1, 'name' => 'Ada Lovelace'])]);

    $record = api(nobody())->getOne('/customers/1');

    expect($record->attributes['name'])->toBe('Ada Lovelace');
    Http::assertSentCount(2);
    Sleep::assertSleptTimes(1);
})->with([502, 503, 504]);

it('tries a read again only as many times as the contract says', function (): void {
    Sleep::fake();
    Http::fake(['*' => Http::response(['detail' => 'Down.'], 503)]);

    expect(fn () => api(nobody())->getOne('/customers/1'))->toThrow(ApiException::class, 'Down.');

    Http::assertSentCount(2);
});

it('does not try again when the contract turns it off', function (): void {
    Sleep::fake();
    Http::fake(['*' => Http::response(['detail' => 'Down.'], 503)]);

    $once = new class(new Environment) extends TramaApiContract
    {
        public function baseUrl(): string
        {
            return 'http://api.test';
        }

        public function config(ApiConfig $config): ApiConfig
        {
            $config->request->readRetries(0);

            return $config;
        }
    };

    expect(fn () => api(nobody(), $once)->getOne('/customers/1'))->toThrow(ApiException::class);

    Http::assertSentCount(1);
    Sleep::assertNeverSlept();
});

it('never tries again a failure that trying again does not change', function (int $status): void {
    Sleep::fake();
    Http::fake(['*' => Http::response(['detail' => 'No.'], $status)]);

    expect(fn () => api(nobody())->getOne('/customers/1'))->toThrow(ApiException::class);

    Http::assertSentCount(1);
})->with([400, 401, 403, 404, 409, 422, 500]);

it('waits what the API asks for when there are too many requests', function (): void {
    Sleep::fake();
    Http::fake(['*' => Http::sequence()
        ->push(['detail' => 'Slow down.'], 429, ['Retry-After' => '1'])
        ->push(['id' => 1, 'name' => 'Ada Lovelace'])]);

    api(nobody())->getOne('/customers/1');

    Http::assertSentCount(2);
    Sleep::assertSequence([Sleep::for(1000)->milliseconds()]);
});

it('shows the error when the API asks for a long wait, or for none', function (array $headers): void {
    Sleep::fake();
    Http::fake(['*' => Http::response(['detail' => 'Slow down.'], 429, $headers)]);

    expect(fn () => api(nobody())->getOne('/customers/1'))->toThrow(ApiException::class, 'Slow down.');

    Http::assertSentCount(1);
})->with([
    'a long wait' => [['Retry-After' => '30']],
    'no wait said' => [[]],
    'a date' => [['Retry-After' => 'Wed, 21 Oct 2026 07:28:00 GMT']],
]);

it('tries again an API that did not answer, and then gives up', function (): void {
    Sleep::fake();
    $tries = 0;

    Http::fake(function () use (&$tries): never {
        $tries++;

        throw new ConnectionException('Nobody there.');
    });

    try {
        api(nobody())->getOne('/customers/1');
    } catch (ApiException $thrown) {
        expect($thrown->status)->toBe(0)
            ->and($tries)->toBe(2);

        return;
    }

    $this->fail('Nothing was thrown.');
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

it('writes one api_call line for a read that was tried again, with its tries, from the record', function (): void {
    Sleep::fake();
    Log::spy();
    Http::fake(['*' => Http::sequence()
        ->push(['detail' => 'Down.'], 503)
        ->push(['id' => 1, 'name' => 'Ada Lovelace'])]);

    $recording = aRecording();

    api(nobody(), recording: $recording)->getOne('/customers/1?expand=group');

    $record = $recording->record([]);

    expect($record->apiCalls)->toHaveCount(1)
        ->and($record->apiCalls[0]->tries)->toBe(2)
        ->and($record->apiCalls[0]->status)->toBe(200)
        ->and($record->apiCalls[0]->path)->toBe('/customers/1')
        ->and($record->apiCalls[0]->source)->toBe('Acme\\CustomerSource')
        ->and($record->apiCalls[0]->problem)->toBeNull()
        // One line for the call, however many times it was tried: no line for the try that failed.
        ->and($record->logs)->toHaveCount(1)
        ->and($record->logs[0]->level)->toBe('info')
        ->and($record->logs[0]->event)->toBe('api_call')
        ->and(array_keys($record->logs[0]->fields))->toBe(['trace_id', 'source', 'method', 'path', 'status', 'latency_ms', 'tries'])
        ->and($record->logs[0]->fields)->toMatchArray(['trace_id' => '4bf92f3577b34da6a3ce929d0e0e4736', 'source' => 'Acme\\CustomerSource', 'method' => 'GET', 'path' => '/customers/1', 'status' => 200, 'tries' => 2])
        ->and($record->logs[0]->fields['latency_ms'])->toBeInt();

    // The line written is the line kept.
    Log::shouldHaveReceived('log')->once()->with('info', 'api_call', $record->logs[0]->fields);
    Log::shouldNotHaveReceived('warning');

    // And the debug panel shows it so.
    config()->set('app.debug', true);

    $footer = app(DebugPlugin::class)->footer($record);

    expect(preg_replace('/\s+/', ' ', view($footer->view, ['data' => $footer->data])->render()))
        ->toContain('<td>/customers/1</td> <td>200</td>')
        ->toContain('<td>2</td>')
        ->toContain('<td>info</td> <td>api_call</td> <td>trace_id=4bf92f3577b34da6a3ce929d0e0e4736 source=Acme\\CustomerSource method=GET path=/customers/1 status=200 latency_ms='.$record->logs[0]->fields['latency_ms'].' tries=2</td>');
});

it('writes an api_error line, after the api_call line, for a call the API refused', function (): void {
    Log::spy();
    Http::fake(['*' => Http::response(['detail' => 'Customer was changed by someone else.'], 409)]);

    $recording = aRecording();

    expect(fn () => api(nobody(), recording: $recording)->getOne('/customers/15'))->toThrow(ConflictException::class);

    $logs = $recording->record([])->logs;

    expect(array_map(static fn ($line): array => [$line->level, $line->event], $logs))->toBe([['info', 'api_call'], ['error', 'api_error']])
        ->and($logs[0]->fields)->toMatchArray(['status' => 409, 'tries' => 1])
        ->and($logs[1]->fields)->toBe([
            'trace_id' => '4bf92f3577b34da6a3ce929d0e0e4736',
            'source' => 'Acme\\CustomerSource',
            'method' => 'GET',
            'path' => '/customers/15',
            'status' => 409,
            'exception' => 'ConflictException',
            'message' => 'Customer was changed by someone else.',
        ]);

    Log::shouldHaveReceived('log')->with('error', 'api_error', $logs[1]->fields)->once();
});

it('writes an api_error line for a call the API did not answer, with every try', function (): void {
    Sleep::fake();
    Http::fake(fn () => throw new ConnectionException('Nobody there.'));

    $recording = aRecording();

    expect(fn () => api(nobody(), recording: $recording)->getOne('/customers/1'))->toThrow(ApiException::class);

    $record = $recording->record([]);

    expect($record->apiCalls)->toHaveCount(1)
        ->and($record->apiCalls[0]->status)->toBe(0)
        ->and($record->apiCalls[0]->tries)->toBe(2)
        ->and(array_column($record->logs, 'event'))->toBe(['api_call', 'api_error'])
        ->and($record->logs[1]->fields)->toMatchArray(['status' => 0, 'exception' => 'ApiException', 'message' => 'The service did not answer. Try again in a moment.']);
});

const TRACEPARENT = '/^00-(?!0{32})([0-9a-f]{32})-(?!0{16})([0-9a-f]{16})-01$/';

it('sends the trace id of the request in a traceparent of W3C Trace Context, whatever the headers of the contract say', function (): void {
    Http::fake(['*' => Http::response(['id' => 1, 'name' => 'Ada Lovelace'])]);

    $loud = new class(new Environment) extends TramaApiContract
    {
        public function baseUrl(): string
        {
            return 'http://api.test';
        }

        public function headers(Session $session): array
        {
            return [...parent::headers($session), 'traceparent' => '00-11111111111111111111111111111111-2222222222222222-01'];
        }
    };

    $recording = aRecording();

    api(nobody(), $loud, $recording)->getOne('/customers/1');

    $record = $recording->record([]);

    Http::assertSent(function ($request) use ($record): bool {
        expect($request->header('traceparent'))->toHaveCount(1)
            ->and(preg_match(TRACEPARENT, $request->header('traceparent')[0], $parts))->toBe(1)
            // The trace id of the header is the one of the record and of the line of the log, and the span is the one of the call.
            ->and($parts[1])->toBe($record->traceId)
            ->and($parts[1])->toBe($record->logs[0]->fields['trace_id'])
            ->and($record->apiCalls[0]->spanIds)->toBe([$parts[2]])
            ->and($request->hasHeader('X-Trace-Id'))->toBeFalse();

        return true;
    });
});

it('gives every call of one request the same trace id and a span id of its own, each try included', function (): void {
    Sleep::fake();
    Http::fake(['*' => Http::sequence()
        ->push(['id' => 1, 'name' => 'Ada Lovelace'])
        ->push(['detail' => 'Down.'], 503)
        ->push(['id' => 2, 'name' => 'Alan Turing'])]);

    $sent = new ArrayObject;
    Event::listen(function (RequestSending $sending) use ($sent): void {
        preg_match(TRACEPARENT, $sending->request->header('traceparent')[0] ?? '', $parts);
        $sent[] = [$parts[1] ?? null, $parts[2] ?? null];
    });

    $recording = aRecording();
    $api = api(nobody(), recording: $recording);

    $api->getOne('/customers/1');
    $api->getOne('/customers/2');

    $calls = $recording->record([])->apiCalls;

    expect($sent)->toHaveCount(3)
        ->and(array_unique(array_column($sent->getArrayCopy(), 0)))->toBe([$recording->traceId])
        ->and(array_unique(array_column($sent->getArrayCopy(), 1)))->toHaveCount(3)
        ->and($calls[0]->spanIds)->toBe([$sent[0][1]])
        ->and($calls[1]->spanIds)->toBe([$sent[1][1], $sent[2][1]]);
});

it('takes the token out of what an API answered, should the API have repeated it, and keeps the path without its query', function (): void {
    Http::fake(['*' => Http::response(['detail' => 'The token planted-token-7f3a9c1e5b2d may not read this.'], 403)]);

    $recording = aRecording();
    $session = new Session('planted-token-7f3a9c1e5b2d', null, new User('1', 'Ana Souza', 'ana@example.com'), []);

    expect(fn () => api($session, recording: $recording)->getOne('/customers/1?secret=1'))->toThrow(ForbiddenException::class);

    $record = $recording->record([]);

    expect($record->apiCalls[0]->problem)->toBe('The token [token] may not read this.')
        ->and($record->apiCalls[0]->status)->toBe(403)
        ->and($record->apiCalls[0]->path)->toBe('/customers/1')
        ->and(serialize($record))->not->toContain('planted-token-7f3a9c1e5b2d');

    config()->set('app.debug', true);

    $footer = app(DebugPlugin::class)->footer($record);

    expect(view($footer->view, ['data' => $footer->data])->render())
        ->toContain('The token [token] may not read this.', '403')
        ->not->toContain('planted-token-7f3a9c1e5b2d');
});
