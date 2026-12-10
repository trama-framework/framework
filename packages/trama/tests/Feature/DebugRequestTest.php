<?php

declare(strict_types=1);

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Trama\Data\Api\Api;
use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\ApiContract;
use Trama\Data\Api\ApiException;
use Trama\Data\Api\TramaApiContract;
use Trama\Data\Criteria;
use Trama\Data\CursorPagination;
use Trama\Data\Environment;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Record\ApiCall;
use Trama\Record\BlockRun;
use Trama\Record\Drawn;
use Trama\Record\ListAnswer;
use Trama\Record\MiddlewareAnswer;
use Trama\Record\MiddlewarePlace;
use Trama\Record\MiddlewareStep;
use Trama\Record\NotReached;
use Trama\Record\Passed;
use Trama\Record\ProjectMethodCall;
use Trama\Record\Recording;
use Trama\Record\Redirected;
use Trama\Record\Refused;
use Trama\Record\RequestEnd;
use Trama\Record\RequestRecord;
use Trama\Record\SentElsewhere;
use Trama\Record\SessionEnd;
use Trama\Record\TramaMethodCall;
use Trama\Record\Unknown;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Plugin\LedHere;
use Trama\Tests\Fixtures\Pages\CountingBlock;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\OpenPage;
use Trama\Tests\Fixtures\Plugins\WatchedPanel;
use Trama\Tests\Fixtures\Plugins\WatchedQueryPanel;

/*
 * What the debug panel shows of a request beyond its path: the query of a
 * page and of each call a source makes, a written list of headers, the
 * blocks of the page, and what was asked of a block that was updated. And
 * where none of it is ever kept: a login, its return, a call of an
 * authenticator, and a record that waits in the session.
 */

const PLANTED_IN_A_QUERY = 'planted-in-a-query-3e81b7';
const PLANTED_IN_A_HEADER = 'planted-in-a-header-a04c5d';
const PLANTED_IN_AN_ARGUMENT = 'planted-in-an-argument-77f2';

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    view()->addNamespace('acme', __DIR__.'/../Fixtures/Plugins/views');

    Route::middleware('web')->group(WatchedPanel::routes());
});

/** Somebody signed in to the watched panel, over an API that answers any list of customers at once. */
function signedInOverAFakeApi(array $answerHeaders = []): void
{
    Http::fake(['*/customers*' => Http::response([
        'items' => [[
            'id' => '1',
            'name' => 'Ada Lovelace',
            'email' => 'ada.lovelace@example.com',
            'blocked' => false,
            'billing_address' => ['zip_code' => '1000-100', 'street' => '10 Market Street', 'city' => 'Lisbon'],
            'group' => ['id' => '1', 'label' => 'Retail'],
            'created_at' => '2026-01-01T09:00:00Z',
            '_meta' => ['version' => '1', 'can' => ['update' => true]],
        ]],
        '_meta' => ['pagination' => ['total' => 60, 'page' => 1, 'page_size' => 25, 'total_pages' => 3], 'can' => ['create' => true]],
    ], 200, $answerHeaders)]);

    session()->put(PanelSessions::key('watched'), app(PanelSessions::class)->sealed(
        new Session('a-token-of-the-test', null, new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
    ));
}

/** @return list<RequestRecord> the records the plugins were handed, from the last time this was asked */
function recordsHanded(): array
{
    $records = config('footers', []);

    config()->set('footers', []);

    return $records;
}

/** The state of the first block of a page, as the page handed it out. */
function firstBlockOf(string $address): string
{
    preg_match('/wire:snapshot="([^"]+)"/', (string) test()->get($address)->assertOk()->getContent(), $found);

    return html_entity_decode($found[1] ?? '', ENT_QUOTES);
}

/**
 * Asks a method of a block, as the browser does.
 *
 * @param  list<mixed>  $arguments
 */
function askOfTheBlock(string $snapshot, string $method, array $arguments, array $headers = []): TestResponse
{
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['method' => $method, 'params' => $arguments]]]],
    ], ['X-Livewire' => '1', ...$headers])->assertOk();
}

/** What the debug plugin sent with the answer of the first block of an update. */
function entryOfTheUpdate(TestResponse $response): string
{
    $html = '';

    foreach ($response->json('components.0.effects.dispatches') ?? [] as $sent) {
        $html .= $sent['params']['html'] ?? '';
    }

    return $html;
}

/** What the debug panel draws for a record. */
function drawnForTheRecord(RequestRecord $record): string
{
    $footer = app(DebugPlugin::class)->footer($record);

    expect($footer)->not->toBeNull();

    return view($footer->view, ['data' => $footer->data])->render();
}

/** The Api tool of a source, over a contract and a record the test holds. */
function apiOver(ApiContract $contract, Recording $recording): Api
{
    return new Api(
        app(Factory::class),
        app(Translator::class),
        $contract,
        $contract->config(new ApiConfig),
        new Session('a-token-of-the-test', null, new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
        $recording,
        'Acme\\CustomerSource',
    );
}

it('keeps the query of a page and of the call its table made, and draws both next to their paths', function (): void {
    signedInOverAFakeApi();

    $html = (string) $this->get('/watched/members?page=2&sort=name&dir=desc')->assertOk()->getContent();
    $record = recordsHanded()[0];

    expect($record->address)->toBe('/watched/members')
        ->and($record->query)->toBe('page=2&sort=name&dir=desc')
        ->and($record->apiCalls)->toHaveCount(1)
        ->and($record->apiCalls[0]->path)->toBe('/customers')
        ->and($record->apiCalls[0]->query)->toBe('order_by=name&order_dir=desc&page=2&page_size=25')
        ->and($html)->toContain(e('GET /watched/members?page=2&sort=name&dir=desc'))
        ->toContain('<td>'.e('/customers?order_by=name&order_dir=desc&page=2&page_size=25').'</td>');
});

it('reads a page change differently from a sort, in the record and on the panel', function (): void {
    signedInOverAFakeApi();

    $block = firstBlockOf('/watched/members');
    recordsHanded();

    $paged = entryOfTheUpdate(askOfTheBlock($block, 'goToPage', [2]));
    $sorted = entryOfTheUpdate(askOfTheBlock($block, 'sortBy', ['name']));
    [$page, $sort] = recordsHanded();

    expect($page->asked)->toEqual(new TramaMethodCall('goToPage', ['2']))
        ->and($page->apiCalls[0]->query)->toBe('page=2&page_size=25')
        ->and($sort->asked)->toEqual(new TramaMethodCall('sortBy', ['"name"']))
        ->and($sort->apiCalls[0]->query)->toBe('order_by=name&order_dir=asc&page=1&page_size=25')
        ->and($paged)->toContain('Update of CustomerTable: goToPage(2)', '<dt>Asked</dt>', e('/customers?page=2&page_size=25'))
        ->not->toContain('sortBy')
        ->and($sorted)->toContain(e('Update of CustomerTable: sortBy("name")'), e('/customers?order_by=name&order_dir=asc&page=1&page_size=25'))
        ->not->toContain('goToPage');
});

it('keeps the arguments of each method Trama defines for a table, each as text', function (string $method, array $arguments, array $kept): void {
    signedInOverAFakeApi();

    $block = firstBlockOf('/watched/members');
    recordsHanded();

    askOfTheBlock($block, $method, $arguments);

    expect(recordsHanded()[0]->asked)->toEqual(new TramaMethodCall($method, $kept));
})->with([
    'goToPage' => ['goToPage', [3], ['3']],
    'sortBy' => ['sortBy', ['name'], ['"name"']],
    'goToCursor' => ['goToCursor', ['b25l'], ['"b25l"']],
    'showFromAddress' => ['showFromAddress', [['page' => '2', 'sort' => 'name']], ['{"page":"2","sort":"name"}']],
    'what is not what the method expects, as it came' => ['goToPage', ['../etc', null], ['"../etc"', 'null']],
]);

it('cuts an argument at 200 characters', function (): void {
    signedInOverAFakeApi();

    $block = firstBlockOf('/watched/members');
    recordsHanded();

    askOfTheBlock($block, 'goToCursor', [str_repeat('a', 5000)]);

    $asked = recordsHanded()[0]->asked;

    expect($asked)->toBeInstanceOf(TramaMethodCall::class)
        ->and($asked->arguments)->toBe(['"'.str_repeat('a', 199)]);
});

it('keeps only the name of a method Trama did not define, never its arguments', function (): void {
    signedInOverAFakeApi();
    Livewire::component('counting-block', CountingBlock::class);

    Route::middleware('web')->get('/elsewhere', fn (): string => Blade::render('@livewire("counting-block", ["panelClass" => $panelClass, "pageClass" => $pageClass])', ['panelClass' => WatchedPanel::class, 'pageClass' => OpenPage::class]));

    $block = firstBlockOf('/elsewhere');
    recordsHanded();

    $response = askOfTheBlock($block, 'add', [PLANTED_IN_AN_ARGUMENT]);
    $record = recordsHanded()[0];

    expect($record->asked)->toEqual(new ProjectMethodCall('add'))
        ->and(entryOfTheUpdate($response))->toContain('add, a method of the project: its arguments are not shown')
        ->and(serialize($record).$response->getContent().serialize(session()->all()))->not->toContain(PLANTED_IN_AN_ARGUMENT);
});

it('lists the blocks of a page, each with its time and its calls, and none for the update of a block', function (): void {
    signedInOverAFakeApi();

    $html = (string) $this->get('/watched/members?page=2')->assertOk()->getContent();
    $record = recordsHanded()[0];

    expect($record->blocks)->toHaveCount(1)
        ->and($record->blocks[0])->toBeInstanceOf(BlockRun::class)
        ->and($record->blocks[0]->block)->toBe(CustomerTable::class)
        ->and($record->blocks[0]->durationMs)->toBeGreaterThan(0.0)->toBeLessThanOrEqual($record->durationMs)
        ->and($record->blocks[0]->apiCalls)->toBe($record->apiCalls)
        ->and($record->asked)->toBeNull()
        ->and($html)->toContain('<summary class="trama-debug-heading">Blocks</summary>', e('GET /customers?page=2&page_size=25 200'));

    $block = firstBlockOf('/watched/members');
    recordsHanded();

    $update = entryOfTheUpdate(askOfTheBlock($block, 'goToPage', [2]));

    expect(recordsHanded()[0]->blocks)->toBe([])
        ->and($update)->not->toContain('>Blocks<');

    // A page with no block says so.
    expect((string) $this->get('/watched/open')->assertOk()->getContent())->toContain('This page has no block.');
});

it('keeps of the headers of a request the written list and nothing else, once for a page and not for the update of a block', function (): void {
    signedInOverAFakeApi();

    $sent = [
        'Accept' => 'text/html',
        'Accept-Language' => 'pt-BR,pt;q=0.9',
        'User-Agent' => 'Acme Browser 1.0',
        'Referer' => 'http://localhost/watched/open?token='.PLANTED_IN_A_QUERY,
        'Authorization' => 'Bearer '.PLANTED_IN_A_HEADER,
        'X-Api-Key' => PLANTED_IN_A_HEADER,
        'X-Forwarded-For' => '10.0.0.7',
    ];

    $html = (string) $this->withUnencryptedCookie('acme_remember', PLANTED_IN_A_HEADER)->get('/watched/members', $sent)->assertOk()->getContent();
    $record = recordsHanded()[0];

    expect($record->headers)->toBe([
        'Accept' => 'text/html',
        'Accept-Language' => 'pt-BR,pt;q=0.9',
        'User-Agent' => 'Acme Browser 1.0',
        'Referer' => '/watched/open',
    ])
        // Folded until it is asked for.
        ->and($html)->toContain('<summary class="trama-debug-heading">Request headers</summary>', '<td>User-Agent</td>', '<td>Acme Browser 1.0</td>')
        ->and(preg_match('/<details class="trama-debug-section"\s*>\s*<summary class="trama-debug-heading">Request headers/', $html))->toBe(1)
        ->and($html.serialize($record).serialize(session()->all()))->not->toContain(PLANTED_IN_A_HEADER, PLANTED_IN_A_QUERY, '10.0.0.7');

    // The update of a block shares the headers of its page: they are not kept again, and not sent again.
    $block = firstBlockOf('/watched/members');
    recordsHanded();

    $response = askOfTheBlock($block, 'goToPage', [2], ['User-Agent' => 'Acme Browser 1.0', 'Authorization' => 'Bearer '.PLANTED_IN_A_HEADER]);
    $update = recordsHanded()[0];

    expect($update->headers)->toBe([])
        ->and($update->query)->toBe('')
        ->and(entryOfTheUpdate($response))->toContain('Update of CustomerTable')->not->toContain('Request headers', 'Acme Browser')
        ->and($response->getContent())->not->toContain(PLANTED_IN_A_HEADER);
});

it('keeps X-Livewire and Content-Type of a request when it has them', function (): void {
    signedInOverAFakeApi();

    $this->get('/watched/members', ['X-Livewire' => '1', 'Content-Type' => 'text/plain'])->assertOk();

    expect(recordsHanded()[0]->headers)->toMatchArray(['X-Livewire' => '1', 'Content-Type' => 'text/plain']);
});

it('keeps of what a call sent only what Trama itself set, never a header or a value of the contract', function (): void {
    Http::fake(['*' => Http::response(['items' => [], '_meta' => ['pagination' => ['total' => 0, 'page' => 1, 'page_size' => 25, 'total_pages' => 0]]])]);

    $keyed = new class(new Environment) extends TramaApiContract
    {
        public function baseUrl(): string
        {
            return 'http://api.test';
        }

        public function headers(Session $session): array
        {
            return [
                ...parent::headers($session),
                'X-Api-Key' => PLANTED_IN_A_HEADER,
                'Accept' => 'application/vnd.acme+json; key='.PLANTED_IN_A_HEADER,
                'Content-Type' => 'application/x-'.PLANTED_IN_A_HEADER,
            ];
        }
    };

    $recording = aRecording();

    apiOver($keyed, $recording)->getPaginated('/customers', new Criteria(page: 2, pageSize: 25));

    $record = $recording->record([]);
    $call = $record->apiCalls[0];

    // The contract did send its own: it is only never kept.
    Http::assertSent(fn ($request): bool => $request->header('X-Api-Key') === [PLANTED_IN_A_HEADER]);

    expect(array_keys($call->sentHeaders))->toBe(['Accept', 'traceparent'])
        ->and($call->sentHeaders['Accept'])->toBe('application/json')
        ->and($call->sentHeaders['traceparent'])->toBe("00-{$record->traceId}-{$call->spanIds[0]}-01")
        ->and(drawnForTheRecord($record))->toContain('Sent Accept: application/json', 'Sent traceparent: 00-')
        ->and(serialize($record).drawnForTheRecord($record))->not->toContain(PLANTED_IN_A_HEADER, 'a-token-of-the-test', 'Authorization', 'X-Api-Key');
});

it('keeps of what an API answered the written list of headers and nothing else', function (): void {
    Http::fake(['*' => Http::response(['id' => 1, 'name' => 'Ada Lovelace'], 200, [
        'Content-Type' => 'application/json',
        'Link' => '<http://api.test/customers?page=3>; rel="next"',
        'RateLimit-Remaining' => '41',
        'X-RateLimit-Limit' => '60',
        'Set-Cookie' => 'api_session='.PLANTED_IN_A_HEADER,
        'X-Request-Key' => PLANTED_IN_A_HEADER,
        'Server' => 'acme',
    ])]);

    $recording = aRecording();

    apiOver(app(TramaApiContract::class), $recording)->getOne('/customers/1');

    $record = $recording->record([]);

    expect($record->apiCalls[0]->answerHeaders)->toBe([
        'Content-Type' => 'application/json',
        'Link' => '<http://api.test/customers?page=3>; rel="next"',
        'RateLimit-Remaining' => '41',
        'X-RateLimit-Limit' => '60',
    ])
        ->and(drawnForTheRecord($record))->toContain('Answered RateLimit-Remaining: 41', 'Answered X-RateLimit-Limit: 60', e('Answered Link: <http://api.test/customers?page=3>; rel="next"'), '6 headers')
        ->and(serialize($record).drawnForTheRecord($record))->not->toContain(PLANTED_IN_A_HEADER, 'Set-Cookie', 'acme');
});

it('keeps Retry-After of an answer that asked to wait', function (): void {
    Http::fake(['*' => Http::response(['title' => 'Too many requests'], 429, ['Retry-After' => '120', 'X-RateLimit-Remaining' => '0'])]);

    $recording = aRecording();

    expect(fn () => apiOver(app(TramaApiContract::class), $recording)->getOne('/customers/1'))->toThrow(ApiException::class);

    $record = $recording->record([]);

    expect($record->apiCalls[0]->answerHeaders)->toMatchArray(['Retry-After' => '120', 'X-RateLimit-Remaining' => '0'])
        ->and(drawnForTheRecord($record))->toContain('Answered Retry-After: 120');
});

it('replaces the value of a name the contract declares hidden before the record has it: not in the record, the page or the session', function (): void {
    Http::fake(['*' => Http::response(['items' => [], '_meta' => ['pagination' => ['total' => 0, 'page' => 1, 'page_size' => 25, 'total_pages' => 0]]])]);

    $keyed = new class(new Environment) extends TramaApiContract
    {
        public function baseUrl(): string
        {
            return 'http://api.test';
        }

        public function listQuery(Criteria $criteria): array
        {
            // A name that only looks like the hidden one is not hidden: a name is matched whole.
            return ['api_key' => PLANTED_IN_A_QUERY, 'api_key_kind' => 'live', ...parent::listQuery($criteria)];
        }

        public function config(ApiConfig $config): ApiConfig
        {
            $config->request->url->hideKeys('api_key');

            return $config;
        }
    };

    $recording = aRecording();

    apiOver($keyed, $recording)->getPaginated('/customers', new Criteria(page: 2, pageSize: 25));

    // The API was asked with the key.
    Http::assertSent(fn ($request): bool => str_contains($request->url(), 'api_key='.PLANTED_IN_A_QUERY));

    $record = $recording->record([]);
    $html = drawnForTheRecord($record);

    // A record that waits keeps no query at all.
    $request = Request::create('/watched/open');
    $request->setLaravelSession(session()->driver());
    app(LedHere::class)->keep($request, new WatchedPanel, $record);

    expect($record->apiCalls[0]->query)->toBe('api_key=[hidden]&api_key_kind=live&page=2&page_size=25')
        ->and($html)->toContain(e('/customers?api_key=[hidden]&api_key_kind=live&page=2&page_size=25'))
        ->and(serialize($record).var_export($record, true).$html.serialize(session()->all()))->not->toContain(PLANTED_IN_A_QUERY);
});

it('hides no name by itself: the default contract declares none', function (): void {
    expect(app(TramaApiContract::class)->config(new ApiConfig)->request->url->resolvedHiddenKeys())->toBe([]);
});

it('keeps no query of a login, and nothing of it reaches the session or the next page', function (): void {
    $this->post('/watched/login?next='.PLANTED_IN_A_QUERY, ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $recording = Recording::of(app('request'));

    expect($recording)->toBeInstanceOf(Recording::class);

    $login = $recording->record([]);
    $waiting = serialize(session()->all());

    $html = (string) $this->get('/watched/open')->assertOk()->getContent();
    $records = recordsHanded();

    expect($login->query)->toBe('')
        ->and($login->headers)->toBe([])
        ->and($login->apiCalls[0]->query)->toBe('')
        ->and($login->apiCalls[0]->sentHeaders)->toBe([])
        ->and($login->apiCalls[0]->answerHeaders)->toBe([])
        ->and($records[0]->ledHere[0]->address)->toBe('/watched/login')
        ->and($html)->toContain('POST /watched/login', '<td class="trama-debug-folded">', 'Not kept')
        ->and(serialize($login).$waiting.$html.serialize($records))->not->toContain(PLANTED_IN_A_QUERY);
});

it('keeps no query of the return of a login made elsewhere, nor of the call its authenticator made', function (): void {
    Route::middleware('web')->group(WatchedQueryPanel::routes());
    Http::fake(['*/auth/me*' => Http::response(['id' => '1'])]);

    $location = (string) $this->get('/watched-query/login/redirect')->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $sent);

    $this->get('/watched-query/login/callback?'.http_build_query(['code' => PLANTED_IN_A_QUERY, 'state' => $sent['state'] ?? '']))->assertRedirect('/watched-query');

    // The authenticator did ask its API with the code in the query.
    Http::assertSent(fn ($request): bool => str_contains($request->url(), 'access_token='.PLANTED_IN_A_QUERY));

    $recording = Recording::of(app('request'));

    expect($recording)->toBeInstanceOf(Recording::class);

    $callback = $recording->record([]);
    $waiting = serialize(session()->get(LedHere::key(new WatchedQueryPanel)));

    recordsHanded();
    $html = (string) $this->get('/watched-query')->assertOk()->getContent();
    $records = recordsHanded();
    $ledHere = $records[0]->ledHere;

    expect($callback->address)->toBe('/watched-query/login/callback')
        ->and($callback->query)->toBe('')
        ->and($callback->apiCalls)->toHaveCount(1)
        ->and($callback->apiCalls[0]->path)->toBe('/auth/me')
        ->and($callback->apiCalls[0]->query)->toBe('')
        ->and($callback->apiCalls[0]->sentHeaders)->toBe([])
        ->and(end($ledHere)->apiCalls[0]->path)->toBe('/auth/me')
        ->and($html)->toContain('GET /watched-query/login/callback', '/auth/me')
        ->and(serialize($callback).$waiting.$html.serialize($records))->not->toContain(PLANTED_IN_A_QUERY);
});

it('keeps nothing but the path in a record that waits in the session: no query, no header, no block, nothing that was asked, no answer, and of what is new only why a session ended', function (): void {
    signedInOverAFakeApi();

    // A page a middleware answered with a redirect, asked for with a query.
    $this->get('/watched/moved?token='.PLANTED_IN_A_QUERY, ['User-Agent' => 'Acme '.PLANTED_IN_A_HEADER])->assertRedirect('/watched/open');

    $waiting = serialize(session()->all());
    $html = (string) $this->get('/watched/open')->assertOk()->getContent();
    $before = recordsHanded()[0]->ledHere[0];

    expect($before->address)->toBe('/watched/moved')
        ->and($before->query)->toBe('')
        ->and($before->headers)->toBe([])
        ->and($html)->toContain('GET /watched/moved')
        ->and($waiting.$html)->not->toContain(PLANTED_IN_A_QUERY, PLANTED_IN_A_HEADER);

    // And a record that has everything, handed to the session: only what a waiting record keeps comes back.
    $full = new RequestRecord(
        traceId: '4bf92f3577b34da6a3ce929d0e0e4736',
        method: 'GET',
        address: '/watched/members',
        panelClass: WatchedPanel::class,
        pageClass: null,
        block: CustomerTable::class,
        durationMs: 1.0,
        middleware: [],
        signedIn: null,
        apiCalls: [$call = new ApiCall('Acme\\CustomerSource', 'GET', '/customers', 200, 1.0, 1, null, ['00f067aa0ba902b7'], 'cursor='.PLANTED_IN_A_QUERY, ['Accept' => PLANTED_IN_A_HEADER], ['Link' => PLANTED_IN_A_HEADER], new ListAnswer(1843, ['field_'.PLANTED_IN_A_HEADER], 25, new CursorPagination(PLANTED_IN_A_QUERY), ['create' => true]))],
        logs: [],
        ledHere: [],
        end: new Drawn,
        query: 'code='.PLANTED_IN_A_QUERY,
        headers: ['Referer' => PLANTED_IN_A_HEADER],
        asked: new TramaMethodCall('goToCursor', [PLANTED_IN_AN_ARGUMENT]),
        blocks: [new BlockRun(CustomerTable::class, 1.0, [$call])],
        sessionEnded: SessionEnd::Refused,
    );

    $request = Request::create('/watched/open');
    $request->setLaravelSession(session()->driver());

    $ledHere = app(LedHere::class);
    $ledHere->keep($request, new WatchedPanel, $full);

    $kept = serialize(session()->all());
    $back = $ledHere->take($request, new WatchedPanel)[0];

    expect($kept)->toContain('/watched/members', '/customers')->not->toContain(PLANTED_IN_A_QUERY, PLANTED_IN_A_HEADER, PLANTED_IN_AN_ARGUMENT, '1843', 'create')
        // Of what is new, only why a session ended waits: a reason, which says nothing of a person.
        ->and($kept)->toContain('session_ended', 'Refused')
        ->and($back->sessionEnded)->toBe(SessionEnd::Refused)
        ->and($back->apiCalls[0]->answer)->toBeNull()
        ->and($back->query)->toBe('')
        ->and($back->headers)->toBe([])
        ->and($back->asked)->toBeNull()
        ->and($back->blocks)->toBe([])
        ->and($back->apiCalls[0]->path)->toBe('/customers')
        ->and($back->apiCalls[0]->query)->toBe('')
        ->and($back->apiCalls[0]->sentHeaders)->toBe([])
        ->and($back->apiCalls[0]->answerHeaders)->toBe([]);
});

it('draws the open panel with its top bar of icon buttons, each part folding, and the number of updates it keeps', function (): void {
    signedInOverAFakeApi();

    $html = (string) $this->get('/watched/members')->assertOk()->getContent();

    expect($html)
        ->toContain('x-data="tramaDebugBar(50)"', 'x-on:keydown.escape.window="closeWithTheKeyboard()"')
        // The buttons of the top bar are icons, each with its name for a screen reader and as a tooltip.
        ->toContain('<button x-on:click="close()" type="button" aria-label="Close the debug panel" title="Close the debug panel" class="trama-debug-button trama-debug-close">')
        ->toContain('aria-label="Fold every entry"', 'title="Fold every entry"', 'class="trama-debug-button trama-debug-fold"')
        ->not->toContain('>Close</button>')
        // The top bar is what changes the height: a separator that can be moved.
        ->toContain('role="separator"', 'aria-orientation="horizontal"', 'aria-valuemax="90"', 'tabindex="0"')
        ->toContain('The last 50 are kept.')
        ->and(preg_match_all('/<details class="trama-debug-section"/', $html))->toBeGreaterThanOrEqual(5)
        ->and($html)->toContain(
            '<summary class="trama-debug-heading">Request</summary>',
            '<summary class="trama-debug-heading">Blocks</summary>',
            '<summary class="trama-debug-heading">Middleware</summary>',
            '<summary class="trama-debug-heading">API calls</summary>',
            '<summary class="trama-debug-heading">Log</summary>',
        );

    // The entry of an update is marked, so that the bar can take the oldest out of the page.
    $update = entryOfTheUpdate(askOfTheBlock(firstBlockOf('/watched/members'), 'goToPage', [2]));

    expect($update)->toContain('<template x-teleport.append="#trama-debug-newest" data-trama-debug-update>');
});

/**
 * The entries of the debug panel in some HTML, in the order they are drawn: the title of each, and whether it is born unfolded.
 *
 * @return list<array{string, bool}>
 */
function entriesDrawn(string $html): array
{
    preg_match_all('/<details class="trama-debug-entry"\\s*(open)?\\s*>\\s*<summary class="trama-debug-entry-title">\\s*<span>([^<]*)<\\/span>/', $html, $found, PREG_SET_ORDER);

    return array_map(static fn (array $entry): array => [html_entity_decode($entry[2], ENT_QUOTES), $entry[1] === 'open'], $found);
}

it('draws a page with no problem folded, its title saying what it is, the time and the calls, after the mark the updates are put at', function (): void {
    signedInOverAFakeApi();

    $html = (string) $this->get('/watched/members?page=2')->assertOk()->getContent();

    expect(entriesDrawn($html))->toBe([['GET /watched/members?page=2', false]])
        ->and(preg_match('/<span>GET \\/watched\\/members\\?page=2<\\/span>\\s*<span class="trama-debug-entry-summary">[0-9.,]+ ms, 1 API call<\\/span>/', $html))->toBe(1)
        // The list starts with the mark, then the page, and ends with how many updates left it.
        ->and(preg_match('/id="trama-debug-entries"[^>]*>\\s*<div id="trama-debug-newest" hidden><\\/div>\\s*<details class="trama-debug-entry"/', $html))->toBe(1)
        ->and(strpos($html, 'class="trama-debug-left"'))->toBeGreaterThan(strrpos($html, 'class="trama-debug-entry"'))
        // Unfolded, an entry shows what it showed before: its parts open, the headers of the request folded.
        ->and(preg_match_all('/<details class="trama-debug-section"\s+open\s*>/', $html))->toBe(5)
        ->and(preg_match_all('/<details class="trama-debug-section"\\s*>/', $html))->toBe(1);

    // The update of a block with no problem is born folded too.
    $update = entryOfTheUpdate(askOfTheBlock(firstBlockOf('/watched/members'), 'goToPage', [2]));

    expect(entriesDrawn($update))->toBe([['Update of CustomerTable: goToPage(2)', false]]);
});

/**
 * The mark of a problem on the title of each entry drawn, in order: its words, or null for an entry with none.
 *
 * @return list<?string>
 */
function marksDrawn(string $html): array
{
    preg_match_all('/<summary class="trama-debug-entry-title">(.*?)<\/summary>/s', $html, $found);

    return array_map(static function (string $title): ?string {
        $marked = preg_match('/<span class="trama-debug-problem" role="img" aria-label="([^"]*)" title="([^"]*)"><svg /', $title, $mark) === 1;

        // The words are there for a screen reader and as a tooltip, the same ones.
        expect($marked ? $mark[1] : '')->toBe($marked ? $mark[2] : '');

        return $marked ? html_entity_decode($mark[1], ENT_QUOTES) : null;
    }, $found[1]);
}

it('draws what led to a page under it, the newest first, all folded: a redirect to the login is not a problem', function (): void {
    // RequireSession sends the person to the login, the login signs them in, and the page opens.
    $this->get('/watched/members')->assertRedirect();
    $this->post('/watched/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $html = (string) $this->get('/watched/open')->assertOk()->getContent();

    expect(entriesDrawn($html))->toBe([
        ['GET /watched/open', false],
        ['POST /watched/login', false],
        ['GET /watched/members', false],
    ])
        ->and(marksDrawn($html))->toBe([null, null, null])
        ->and($html)->not->toContain('trama-debug-problem')
        // The line of the middleware that sent the person away says so in a colour that is not the one of an error.
        ->toContain('<tr class="trama-debug-sent">')
        ->not->toContain('<tr class="trama-debug-bad">');
});

it('unfolds and marks a login the API refused, and leaves the one it accepted folded', function (): void {
    $this->post('/watched/login', ['email' => 'ana@example.com', 'password' => 'not-her-password'])->assertRedirect('/watched/login');
    $this->post('/watched/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $html = (string) $this->get('/watched/open')->assertOk()->getContent();

    expect(entriesDrawn($html))->toBe([
        ['GET /watched/open', false],
        ['POST /watched/login', false],
        ['POST /watched/login', true],
    ])
        ->and(marksDrawn($html))->toBe([null, null, 'A call to the API failed']);
});

it('says what a problem is, and marks the title of an entry that has one', function (array $apiCalls, array $middleware, RequestEnd $end, ?string $problem): void {
    $call = static fn (int $status): ApiCall => new ApiCall('Acme\\CustomerSource', 'GET', '/customers', $status, 1.0, 1, null);
    $step = static fn (MiddlewareAnswer $answer): MiddlewareStep => new MiddlewareStep('Acme\\Guard', MiddlewarePlace::Route, $answer);

    $html = drawnForTheRecord(new RequestRecord('4bf92f3577b34da6a3ce929d0e0e4736', 'GET', '/somewhere', null, null, null, 1.0, array_map($step, $middleware), null, array_map($call, $apiCalls), [], [], $end));

    // Born unfolded only with a problem, and then with its mark, which is an icon with its words: never colour alone.
    expect(entriesDrawn($html))->toBe([['GET /somewhere', $problem !== null]])
        ->and(marksDrawn($html))->toBe([$problem]);
})->with([
    'nothing happened' => [[], [], new Drawn, null],
    'calls that succeeded, a middleware that passed and one not reached' => [[200, 204], [new Passed, new NotReached], new Drawn, null],
    'a call answered 404' => [[404], [], new Drawn, 'A call to the API failed'],
    'a call answered 500, after one that succeeded' => [[200, 500], [], new Drawn, 'A call to the API failed'],
    'a call that was not answered' => [[0], [], new Drawn, 'A call to the API failed'],
    'a call answered with a redirect, which is not a success' => [[302], [], new Drawn, 'A call to the API failed'],
    'a middleware that refused' => [[], [new Passed, new Refused(403)], new Drawn, 'A middleware refused'],
    'a plain redirect' => [[], [new Redirected('/login')], new SentElsewhere('/login'), null],
    'a redirect, and the API refused the token with 401' => [[401], [new Redirected('/login')], new SentElsewhere('/login'), 'A call to the API failed'],
    'what cannot be told, in a request that ended in a redirect' => [[], [new Unknown, new Unknown], new SentElsewhere('/elsewhere'), null],
    'what cannot be told, in a request that did not' => [[], [new Unknown, new Unknown], new Drawn, 'A middleware refused'],
    'a call that failed and a middleware that refused' => [[500, 404], [new Refused(429)], new Drawn, 'A call to the API failed. A middleware refused'],
]);
