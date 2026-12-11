<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Trama\Data\Api\Api;
use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\ApiContract;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\ApiList;
use Trama\Data\Api\ApiResponse;
use Trama\Data\Api\TramaApiContract;
use Trama\Data\Criteria;
use Trama\Data\CursorPagination;
use Trama\Data\Environment;
use Trama\Data\Pagination;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Record\ListAnswer;
use Trama\Record\Passed;
use Trama\Record\RecordAnswer;
use Trama\Record\Recording;
use Trama\Record\Redirected;
use Trama\Record\RequestRecord;
use Trama\Record\SentElsewhere;
use Trama\Record\SessionEnd;
use Trama\Screen\Auth\Authenticator;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Plugin\LedHere;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\Guards\Mark;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Plugins\WatchedPanel;

/*
 * Two things the record of a request tells: what an API answered to a call
 * that succeeded, as a summary with no value of any field, and why the
 * session a person had ended, when it did.
 */

const PLANTED_IN_A_RECORD = 'planted-in-a-record-5b90e1c4';

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    view()->addNamespace('acme', __DIR__.'/../Fixtures/Plugins/views');

    Route::middleware('web')->group(WatchedPanel::routes());
});

/** The Api tool of a source, over a contract and a record the test holds. */
function anApi(Recording $recording, ?ApiContract $contract = null, ?Session $session = null): Api
{
    return new Api(
        app(Factory::class),
        app(Translator::class),
        $contract ??= app(TramaApiContract::class),
        $contract->config(new ApiConfig),
        $session ?? new Session('a-token-of-the-test', null, new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
        $recording,
        'Acme\\CustomerSource',
    );
}

/** An API that answers every call with this very text, so that its size is known to the byte. */
function answering(string $body, int $status = 200): void
{
    // A fake of its own each time: the answers of one before it are not given again.
    Http::swap(new Factory);
    Http::fake(['*' => Http::response($body, $status, ['Content-Type' => 'application/json'])]);
}

/** What the debug panel draws for a record. */
function drawnByThePanel(RequestRecord $record): string
{
    $footer = app(DebugPlugin::class)->footer($record);

    expect($footer)->not->toBeNull();

    return view($footer->view, ['data' => $footer->data])->render();
}

/** Everything a record could leak to: itself, what the panel draws of it, and the session of Laravel once it waits there. */
function everywhereARecordGoes(RequestRecord $record): string
{
    $request = Request::create('/watched/open');
    $request->setLaravelSession(session()->driver());

    app(LedHere::class)->keep($request, new WatchedPanel, $record);

    return serialize($record).var_export($record, true).drawnByThePanel($record).serialize(session()->all());
}

/** Somebody with a session in the watched panel that ends when the test says. */
function aSessionThatEnds(?string $when, string $token = 'a-token-of-the-test', ?User $user = null): void
{
    session()->put(PanelSessions::key('watched'), app(PanelSessions::class)->sealed(
        new Session($token, $when === null ? null : Authenticator::now()->modify($when), $user ?? new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
    ));
}

/** The record of the last request the test made. */
function theRecordOfTheRequest(): RequestRecord
{
    $recording = Recording::of(app('request'));

    expect($recording)->toBeInstanceOf(Recording::class);

    return $recording->record([]);
}

/** The record of the page a plugin was handed last. */
function theRecordHanded(): RequestRecord
{
    $records = config('footers', []);

    config()->set('footers', []);

    expect($records)->not->toBe([]);

    return end($records);
}

it('summarises a list in numbered pages as the contract read it, with the size of the body as it arrived and no value of any field', function (): void {
    $body = json_encode([
        'items' => [
            ['id' => '7', 'name' => PLANTED_IN_A_RECORD, 'billing_address' => ['city' => 'city-'.PLANTED_IN_A_RECORD], '_meta' => ['version' => '3', 'can' => ['update' => true]]],
            ['id' => '8', 'name' => 'Grace Hopper', 'email' => 'only-the-second-has-it@example.com', 'notes' => str_repeat('n', 900), '_meta' => ['version' => '1']],
        ],
        '_meta' => ['pagination' => ['total' => 60, 'page' => 2, 'page_size' => 25, 'total_pages' => 3], 'can' => ['create' => true, 'export' => false]],
    ], JSON_PRETTY_PRINT);

    answering($body);

    $recording = aRecording();
    $list = anApi($recording)->getPaginated('/customers', new Criteria(page: 2, pageSize: 25));
    $record = $recording->record([]);
    $answer = $record->apiCalls[0]->answer;

    // The source got the values. The record did not.
    expect($list->items[0]->attributes['name'])->toBe(PLANTED_IN_A_RECORD)
        ->and($answer)->toEqual(new ListAnswer(
            bytes: strlen($body),
            // The names of the first record, as the API writes them: the second has one more, which is not here.
            fields: ['id', 'name', 'billing_address'],
            records: 2,
            pagination: new Pagination(total: 60, page: 2, pageSize: 25, totalPages: 3),
            can: ['create' => true, 'export' => false],
        ))
        ->and(drawnByThePanel($record))->toContain(
            '2 records, '.number_format(strlen($body) / 1024, 1).' KB',
            'Records: 2',
            'Pagination: page 2 of 3, 25 a page, 60 in all',
            'Fields: id, name, billing_address',
            'Can: create yes, export no',
            'Size: '.number_format(strlen($body)).' bytes',
        )
        ->and(everywhereARecordGoes($record))->not->toContain(PLANTED_IN_A_RECORD, 'Grace Hopper', 'only-the-second-has-it');
});

it('summarises a list paginated by cursor, one that is not cut in pages, and an empty one', function (): void {
    answering($byCursor = '{"items":[{"id":"1","what":"moved"}],"_meta":{"pagination":{"next_cursor":"b25l","previous_cursor":null,"page_size":20}}}');

    $recording = aRecording();
    anApi($recording)->getPaginated('/events', new Criteria(pageSize: 20));

    answering($whole = '{"items":[{"id":"1","label":"Retail"},{"id":"2","label":"Wholesale"},{"id":"3","label":"Workshop"}]}');
    anApi($recording)->getCollection('/groups');

    answering($empty = '{"items":[],"_meta":{"pagination":{"total":0,"page":1,"page_size":25,"total_pages":0}}}');
    anApi($recording)->getPaginated('/customers', new Criteria(page: 1, pageSize: 25));

    $record = $recording->record([]);

    expect(array_column($record->apiCalls, 'answer'))->toEqual([
        new ListAnswer(strlen($byCursor), ['id', 'what'], 1, new CursorPagination(next: 'b25l', previous: null, pageSize: 20), []),
        new ListAnswer(strlen($whole), ['id', 'label'], 3, null, []),
        new ListAnswer(strlen($empty), [], 0, new Pagination(0, 1, 25, 0), []),
    ])
        ->and(drawnByThePanel($record))->toContain(
            '1 record, '.strlen($byCursor).' B',
            'Pagination: by cursor, 20 a page, a next page, no previous page',
            '3 records, '.strlen($whole).' B',
            'Pagination: not cut in pages',
            '0 records, '.strlen($empty).' B',
            'Fields: none',
            'Can: the API does not say',
        );
});

it('summarises one record: its fields and what the person may do, with its size in sight', function (): void {
    answering($body = '{"id":"7","name":"'.PLANTED_IN_A_RECORD.'","blocked":false,"_meta":{"version":"3","can":{"update":true,"delete":false}}}');

    $recording = aRecording();
    anApi($recording)->getOne('/customers/7');
    $record = $recording->record([]);

    expect($record->apiCalls[0]->answer)->toEqual(new RecordAnswer(strlen($body), ['id', 'name', 'blocked'], ['update' => true, 'delete' => false]))
        ->and(drawnByThePanel($record))->toContain('1 record, '.strlen($body).' B', 'Fields: id, name, blocked', 'Can: update yes, delete no')
        ->not->toContain('Records:', 'Pagination:')
        ->and(everywhereARecordGoes($record))->not->toContain(PLANTED_IN_A_RECORD);
});

it('summarises what the demo API really answers, for a list in numbered pages and for one by cursor', function (): void {
    $recording = aRecording();
    $api = anApi($recording, session: DemoApi::signIn(DemoApi::EVERYTHING));

    $customers = $api->getPaginated('/customers', new Criteria(page: 2, pageSize: 25));
    $events = $api->getPaginated('/events', new Criteria(pageSize: 20));

    [$numbered, $byCursor] = array_column($recording->record([])->apiCalls, 'answer');

    expect($numbered)->toBeInstanceOf(ListAnswer::class)
        ->and($numbered->records)->toBe(25)->toBe(count($customers->items))
        ->and($numbered->pagination)->toEqual($customers->pagination)->toBeInstanceOf(Pagination::class)
        ->and($numbered->fields)->toBe(array_keys($customers->items[0]->attributes))->toContain('name', 'email')
        ->and($numbered->bytes)->toBeGreaterThan(1000)
        ->and($byCursor->records)->toBe(count($events->items))
        ->and($byCursor->pagination)->toEqual($events->pagination)->toBeInstanceOf(CursorPagination::class);
});

it('has no summary for a call that failed, for one that was not answered, and for a call of an authenticator', function (): void {
    answering('{"title":"It broke","detail":"'.PLANTED_IN_A_RECORD.'"}', 500);

    $recording = aRecording();

    expect(fn () => anApi($recording)->getOne('/customers/7'))->toThrow(ApiException::class);

    Http::fake(['*' => fn () => throw new ConnectionException('Nobody there.')]);

    $nowhere = new class(new Environment) extends TramaApiContract
    {
        public function config(ApiConfig $config): ApiConfig
        {
            $config->request->readRetries(0);

            return $config;
        }
    };

    expect(fn () => anApi($recording, $nowhere)->getOne('/customers/7'))->toThrow(ApiException::class);

    $record = $recording->record([]);

    expect(array_map(static fn ($call): array => [$call->status, $call->answer], $record->apiCalls))->toBe([[500, null], [0, null]])
        ->and(substr_count(drawnByThePanel($record), '<td class="trama-debug-folded"> None </td>'))->toBe(2);

    // A login: the call of its authenticator, for real.
    Http::swap(new Factory);
    $this->post('/watched/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $login = theRecordOfTheRequest();

    expect($login->apiCalls)->toHaveCount(1)
        ->and($login->apiCalls[0]->status)->toBe(200)
        ->and($login->apiCalls[0]->answer)->toBeNull();
});

it('notes a call once in the record and once in the log, where the summary is not written', function (): void {
    answering('{"items":[{"id":"1","name":"Ada"}]}');

    $lines = new ArrayObject;
    Event::listen(function (MessageLogged $logged) use ($lines): void {
        $lines[] = [$logged->message, array_keys($logged->context)];
    });

    $recording = aRecording();
    anApi($recording)->getCollection('/customers');
    $record = $recording->record([]);

    expect($record->apiCalls)->toHaveCount(1)
        ->and($record->apiCalls[0]->answer)->toBeInstanceOf(ListAnswer::class)
        ->and($lines->getArrayCopy())->toBe([['api_call', ['trace_id', 'source', 'method', 'path', 'status', 'latency_ms', 'tries']]])
        ->and($record->logs)->toHaveCount(1);
});

it('notes the call with its status and no summary when the contract throws while it reads an answer that succeeded', function (): void {
    answering('{"items":"not a list"}');

    $careless = new class(new Environment) extends TramaApiContract
    {
        public function readList(ApiResponse $response): ApiList
        {
            throw new RuntimeException('This contract cannot read that.');
        }
    };

    $recording = aRecording();

    expect(fn () => anApi($recording, $careless)->getCollection('/customers'))->toThrow(RuntimeException::class, 'This contract cannot read that.');

    $record = $recording->record([]);

    // Not a third kind of answer: the call as it went, with nothing read from it.
    expect($record->apiCalls)->toHaveCount(1)
        ->and($record->apiCalls[0]->status)->toBe(200)
        ->and($record->apiCalls[0]->problem)->toBeNull()
        ->and($record->apiCalls[0]->answer)->toBeNull()
        ->and(array_column($record->logs, 'event'))->toBe(['api_call']);
});

it('says a session ended because its token expired, forgets it, and marks the request on the next page', function (): void {
    aSessionThatEnds('-1 minute');

    $this->get('/watched/members')->assertRedirect();

    $record = theRecordOfTheRequest();
    $waiting = serialize(session()->get(LedHere::key(new WatchedPanel)));

    expect($record->sessionEnded)->toBe(SessionEnd::Expired)
        ->and($record->signedIn)->toBeNull()
        ->and($record->apiCalls)->toBe([])
        ->and($waiting)->toContain('session_ended', 'Expired')
        // The session is gone: the request after this one finds nobody, and no session that ends again.
        ->and(session()->has(PanelSessions::key('watched')))->toBeFalse();

    $html = (string) $this->get('/watched/open')->assertOk()->getContent();
    $page = theRecordHanded();

    expect($page->sessionEnded)->toBeNull()
        ->and($page->ledHere)->toHaveCount(1)
        ->and($page->ledHere[0]->sessionEnded)->toBe(SessionEnd::Expired)
        // The page is folded and has no mark. The request whose session ended is unfolded, and its mark says why.
        ->and(preg_match_all('/<details class="trama-debug-entry"\s*>/', $html))->toBe(1)
        ->and(preg_match_all('/<details class="trama-debug-entry"\s+open\s*>/', $html))->toBe(1)
        ->and(substr_count($html, 'class="trama-debug-problem"'))->toBe(1)
        ->and($html)->toContain('aria-label="The session ended: the token expired" title="The session ended: the token expired"')
        ->toContain('<dd>Nobody. The session ended: the token expired</dd>');
});

it('says a session ended because its token was close to its end and the API refused to exchange it', function (): void {
    Http::fake(['*/auth/refresh' => Http::response(['title' => 'Not this token'], 401)]);
    aSessionThatEnds('+30 seconds');

    $this->get('/watched/members')->assertRedirect();

    $record = theRecordOfTheRequest();

    expect($record->sessionEnded)->toBe(SessionEnd::NotRenewed)
        ->and($record->signedIn)->toBeNull()
        ->and(array_map(static fn ($call): array => [$call->path, $call->status], $record->apiCalls))->toBe([['/auth/refresh', 401]])
        ->and(session()->has(PanelSessions::key('watched')))->toBeFalse();

    $html = (string) $this->get('/watched/open')->assertOk()->getContent();

    expect(theRecordHanded()->ledHere[0]->sessionEnded)->toBe(SessionEnd::NotRenewed)
        ->and($html)->toContain('aria-label="The session ended: the token could not be renewed. A call to the API failed"');
});

it('ends no session when the exchange fails for a reason that may pass: the token still works until its end', function (): void {
    Http::fake([
        '*/auth/refresh' => Http::response(['title' => 'Try later'], 500),
        '*/customers*' => Http::response(['items' => [], '_meta' => ['pagination' => ['total' => 0, 'page' => 1, 'page_size' => 25, 'total_pages' => 0]]]),
    ]);
    aSessionThatEnds('+30 seconds');

    $this->get('/watched/members')->assertOk();

    $record = theRecordHanded();

    expect($record->sessionEnded)->toBeNull()
        ->and($record->signedIn?->user->email)->toBe('ana@example.com');
});

it('says a session ended because the API refused the token in the middle of a request, with who was signed in until then', function (): void {
    Http::fake(['*/customers*' => Http::response(['title' => 'Unauthenticated'], 401)]);
    aSessionThatEnds('+1 hour', 'a-token-the-api-no-longer-takes');

    $this->get('/watched/members')->assertRedirect();

    expect(session()->has(PanelSessions::key('watched')))->toBeFalse();

    // The page is asked again, finds nobody and sends to the login. Then an open page shows the way.
    $this->get('/watched/members')->assertRedirect();

    $html = (string) $this->get('/watched/open')->assertOk()->getContent();
    $ledHere = theRecordHanded()->ledHere;

    expect($ledHere)->toHaveCount(2)
        // Both facts, of one request: somebody was signed in, and the session ended.
        ->and($ledHere[0]->sessionEnded)->toBe(SessionEnd::Refused)
        ->and($ledHere[0]->signedIn?->user->name)->toBe('Ana Souza')
        // One record for that request, and it says who sent the person away: the middleware, asked again after the refusal.
        ->and(array_map(static fn ($step): string => $step->answer::class, $ledHere[0]->middleware))->toBe([Passed::class, Redirected::class])
        ->and($html)->toContain('Sent to /watched/login by the middleware RequireSession')
        ->and(array_map(static fn ($call): array => [$call->path, $call->status], $ledHere[0]->apiCalls))->toBe([['/customers', 401]])
        // The request after it had nobody, and no session ended in it.
        ->and($ledHere[1]->sessionEnded)->toBeNull()
        ->and($ledHere[1]->signedIn)->toBeNull()
        ->and($html)->toContain('aria-label="The session ended: the API refused the token. A call to the API failed"')
        ->toContain(e('Ana Souza <ana@example.com>, id 1. The session ended: the API refused the token'))
        ->not->toContain('a-token-the-api-no-longer-takes');
});

it('says who was signed in by the username when the API gave no email, in the record kept for the way here and in the panel', function (): void {
    Http::fake(['*/customers*' => Http::response(['title' => 'Unauthenticated'], 401)]);
    aSessionThatEnds('+1 hour', user: new User('2', 'Ana of Acme', username: 'acme-ana'));

    $this->get('/watched/members')->assertRedirect();
    $this->get('/watched/members')->assertRedirect();

    $html = (string) $this->get('/watched/open')->assertOk()->getContent();

    expect(theRecordHanded()->ledHere[0]->signedIn?->user)->toEqual(new User('2', 'Ana of Acme', username: 'acme-ana'))
        ->and($html)->toContain(e('Ana of Acme <acme-ana>, id 2. The session ended: the API refused the token'));
});

it('ends no session for someone who never signed in: the request sent to the login stays folded and unmarked', function (): void {
    $this->get('/watched/members')->assertRedirect();

    expect(theRecordOfTheRequest()->sessionEnded)->toBeNull()
        ->and(serialize(session()->all()))->not->toContain('Expired', 'NotRenewed', 'Refused');

    $html = (string) $this->get('/watched/open')->assertOk()->getContent();
    $page = theRecordHanded();

    expect($page->sessionEnded)->toBeNull()
        ->and($page->ledHere[0]->sessionEnded)->toBeNull()
        ->and($page->ledHere[0]->signedIn)->toBeNull()
        ->and($html)->not->toContain('trama-debug-problem', 'The session ended')
        ->and(preg_match_all('/<details class="trama-debug-entry"\s+open\s*>/', $html))->toBe(0)
        ->and(preg_match_all('/<details class="trama-debug-entry"\s*>/', $html))->toBe(2);
});

it('ends no session for a good one, and for a token with no end known', function (?string $when): void {
    Http::fake(['*/customers*' => Http::response(['items' => [], '_meta' => ['pagination' => ['total' => 0, 'page' => 1, 'page_size' => 25, 'total_pages' => 0]]])]);
    aSessionThatEnds($when);

    $this->get('/watched/members')->assertOk();

    expect(theRecordHanded()->sessionEnded)->toBeNull();
})->with(['in an hour' => '+1 hour', 'never, as far as the API says' => null]);

/** How many records wait in the session of Laravel for the watched panel. */
function waitingRecords(): int
{
    $waiting = session()->get(LedHere::key(new WatchedPanel));

    return is_array($waiting) ? count($waiting) : 0;
}

/**
 * Asks something of a block of the watched panel, as the browser does.
 *
 * @param  list<mixed>  $arguments
 */
function askTheWatchedBlock(string $snapshot, string $method, array $arguments): TestResponse
{
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['method' => $method, 'params' => $arguments]]]],
    ], ['X-Livewire' => '1'])->assertOk();
}

/** The state of the first block of a page of the watched panel, as the page handed it out. */
function theBlockOf(string $address): string
{
    preg_match('/wire:snapshot="([^"]+)"/', (string) test()->get($address)->assertOk()->getContent(), $found);

    return html_entity_decode($found[1] ?? '', ENT_QUOTES);
}

it('leaves one record waiting for a page whose block was stopped while it opened, with what the middleware answered when it was asked again', function (): void {
    Http::fake(['*/customers*' => Http::response(['title' => 'Unauthenticated'], 401)]);
    aSessionThatEnds('+1 hour', 'a-token-the-api-no-longer-takes');

    $this->get('/watched/members')->assertRedirect();

    $traceId = theRecordOfTheRequest()->traceId;

    expect(waitingRecords())->toBe(1);

    $this->get('/watched/open')->assertOk();
    $ledHere = theRecordHanded()->ledHere;

    // The one record is the whole one: the call, the reason the session ended, and the steps.
    expect($ledHere)->toHaveCount(1)
        ->and($ledHere[0]->traceId)->toBe($traceId)
        ->and(array_map(static fn ($call): array => [$call->path, $call->status], $ledHere[0]->apiCalls))->toBe([['/customers', 401]])
        ->and($ledHere[0]->sessionEnded)->toBe(SessionEnd::Refused)
        ->and(array_map(static fn ($step): array => [$step->name, $step->answer::class], $ledHere[0]->middleware))->toBe([
            [Mark::class.':panel', Passed::class],
            [RequireSession::class, Redirected::class],
        ])
        ->and($ledHere[0]->end)->toEqual(new SentElsewhere('/watched/login'));
});

/** An API that lists no customer for a good token, and refuses the one it no longer takes. */
function anApiThatRefusesOneToken(): void
{
    Http::fake(['*/customers*' => fn ($request) => str_contains($request->header('Authorization')[0] ?? '', 'a-token-the-api-no-longer-takes')
        ? Http::response(['title' => 'Unauthenticated'], 401)
        : Http::response(['items' => [], '_meta' => ['pagination' => ['total' => 0, 'page' => 1, 'page_size' => 25, 'total_pages' => 0]]]),
    ]);
}

it('leaves one record waiting for the update of a block that a middleware sent elsewhere', function (): void {
    anApiThatRefusesOneToken();
    aSessionThatEnds('+1 hour');

    $block = theBlockOf('/watched/members');

    // The session is gone when the block is updated: RequireSession sends the person to the login.
    session()->forget(PanelSessions::key('watched'));
    session()->save();

    askTheWatchedBlock($block, 'goToPage', [2]);

    expect(waitingRecords())->toBe(1);

    $this->get('/watched/open')->assertOk();
    $ledHere = theRecordHanded()->ledHere;

    expect($ledHere)->toHaveCount(1)
        ->and($ledHere[0]->block)->toBe(CustomerTable::class)
        ->and($ledHere[0]->sessionEnded)->toBeNull()
        ->and($ledHere[0]->apiCalls)->toBe([])
        ->and(array_map(static fn ($step): string => $step->answer::class, $ledHere[0]->middleware))->toBe([Passed::class, Redirected::class]);
});

it('leaves one record waiting for the update of a block whose token the API refused in the middle of it', function (): void {
    anApiThatRefusesOneToken();
    aSessionThatEnds('+1 hour');

    $block = theBlockOf('/watched/members');

    // The same person, with a token the API stopped taking since the page opened.
    aSessionThatEnds('+1 hour', 'a-token-the-api-no-longer-takes');
    session()->save();

    askTheWatchedBlock($block, 'goToPage', [2]);

    expect(waitingRecords())->toBe(1);

    $this->get('/watched/open')->assertOk();
    $ledHere = theRecordHanded()->ledHere;

    expect($ledHere)->toHaveCount(1)
        ->and($ledHere[0]->block)->toBe(CustomerTable::class)
        ->and($ledHere[0]->sessionEnded)->toBe(SessionEnd::Refused)
        ->and(array_map(static fn ($call): array => [$call->path, $call->status], $ledHere[0]->apiCalls))->toBe([['/customers', 401]])
        ->and(array_map(static fn ($step): string => $step->answer::class, $ledHere[0]->middleware))->toBe([Passed::class, Redirected::class]);
});

it('counts a request once among the five that wait, whoever stopped it', function (): void {
    Http::fake(['*/customers*' => Http::response(['title' => 'Unauthenticated'], 401)]);

    // Seven pages in a row whose block is stopped while they open.
    foreach (range(1, 7) as $time) {
        aSessionThatEnds('+1 hour', 'a-token-the-api-no-longer-takes');

        $this->get('/watched/members')->assertRedirect();

        expect(waitingRecords())->toBe(min($time, 5));
    }

    $this->get('/watched/open')->assertOk();

    // Five requests, not two and a half.
    expect(array_unique(array_column(theRecordHanded()->ledHere, 'traceId')))->toHaveCount(5);
});
