<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Record\Drawn;
use Trama\Record\MiddlewareAnswer;
use Trama\Record\MiddlewarePlace;
use Trama\Record\MiddlewareStep;
use Trama\Record\NotReached;
use Trama\Record\Passed;
use Trama\Record\Redirected;
use Trama\Record\Refused;
use Trama\Record\RequestRecord;
use Trama\Record\SentElsewhere;
use Trama\Record\Unknown;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Screen\Http\FindsTheSession;
use Trama\Screen\Http\NotesTheStep;
use Trama\Screen\Plugin\LedHere;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Guards\Mark;
use Trama\Tests\Fixtures\Guards\OnlyWhoMayDelete;
use Trama\Tests\Fixtures\Pages\CustomerListPage;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EmptyPage;
use Trama\Tests\Fixtures\Pages\GroupTable;
use Trama\Tests\Fixtures\Pages\ShopPanel;
use Trama\Tests\Fixtures\Pages\WrongPanel;
use Trama\Tests\Fixtures\Plugins\NosyPlugin;
use Trama\Tests\Fixtures\Plugins\NotingPlugin;
use Trama\Tests\Fixtures\Plugins\SendsAwayFirst;
use Trama\Tests\Fixtures\Plugins\SendsToTheOpenPage;
use Trama\Tests\Fixtures\Plugins\SendsWithAToken;
use Trama\Tests\Fixtures\Plugins\SupportCodePlugin;
use Trama\Tests\Fixtures\Plugins\WatchedPanel;

/*
 * A panel names its plugins, and each one is asked what it shows at the foot
 * of the page: once for a page that opens, once for each update of a block,
 * with the record of that request. The debug plugin is the first of them.
 */

const PLANTED_TOKEN = 'planted-token-7f3a9c1e5b2d';

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    view()->addNamespace('acme', __DIR__.'/../Fixtures/Plugins/views');
});

afterEach(function (): void {
    unset($_ENV['TRAMA_DEBUG_PANEL']);
});

function watched(): void
{
    Route::middleware('web')->group(WatchedPanel::routes());
}

function signInToWatched(string $email): void
{
    test()->post('/watched/login', ['email' => $email, 'password' => 'trama-demo'])->assertRedirect();
}

/** @return list<string> the state of each block of a page, as the page handed it out */
function watchedBlocksOf(string $address): array
{
    preg_match_all('/wire:snapshot="([^"]+)"/', (string) test()->get($address)->assertOk()->getContent(), $found);

    return array_map(static fn (string $snapshot): string => html_entity_decode($snapshot, ENT_QUOTES), $found[1]);
}

/**
 * @param  list<string>  $snapshots
 */
function sendWatchedUpdates(array $snapshots, array $headers = []): TestResponse
{
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => array_map(static fn (string $snapshot): array => ['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['method' => '$refresh', 'params' => []]]], $snapshots),
    ], ['X-Livewire' => '1', ...$headers]);
}

/** @return list<RequestRecord> the records the plugins were handed, from the last time this was asked */
function footersAsked(): array
{
    $records = config('footers', []);

    config()->set('footers', []);

    return $records;
}

/** @return list<array{string, MiddlewarePlace, MiddlewareAnswer}> */
function stepsOf(RequestRecord $record): array
{
    return array_map(static fn (MiddlewareStep $step): array => [$step->name, $step->declaredIn, $step->answer], $record->middleware);
}

function registering(WrongPanel $panel): string
{
    app()->bind(WrongPanel::class, fn (): WrongPanel => $panel);

    try {
        Route::middleware('web')->group(WrongPanel::routes());
    } catch (LogicException $refused) {
        return $refused->getMessage();
    }

    return 'It was not refused.';
}

/** Somebody signed in with a token the test knows, over an API that answers at once. */
function plantAToken(): void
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
        '_meta' => ['pagination' => ['total' => 1, 'page' => 1, 'page_size' => 25, 'total_pages' => 1], 'can' => ['create' => true]],
    ])]);

    session()->put(PanelSessions::key('watched'), app(PanelSessions::class)->sealed(
        new Session(PLANTED_TOKEN, null, new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
    ));
}

it('refuses a panel that names something that is not a plugin', function (): void {
    expect(registering(new WrongPanel(plugins: [EmptyPage::class])))
        ->toBe('The panel ['.WrongPanel::class.'] lists ['.EmptyPage::class.'] in plugins(), and it does not extend Plugin.');
});

it('refuses a panel that names the same plugin twice', function (): void {
    expect(registering(new WrongPanel(plugins: [NotingPlugin::class, DebugPlugin::class, NotingPlugin::class])))
        ->toBe('The panel ['.WrongPanel::class.'] lists the plugin ['.NotingPlugin::class.'] twice in plugins(). Name each plugin once.');
});

it('refuses a plugin that asks for the session in its constructor, and says where who is signed in is', function (): void {
    expect(registering(new WrongPanel(plugins: [NosyPlugin::class])))
        ->toBe('The plugin ['.NosyPlugin::class.'] of the panel ['.WrongPanel::class.'] asks for a Session in its constructor. A plugin is built for the panel, not for one person: who is signed in is in signedIn of the RequestRecord a plugin receives in footer() and in sidebarFooter().');
});

it('asks each plugin once for a page that opens, with the record of that request', function (): void {
    watched();
    signInToWatched('ana@example.com');
    footersAsked();

    $html = (string) $this->get('/watched/members?page=1')->assertOk()->getContent();
    $records = footersAsked();

    expect($records)->toHaveCount(1);

    $record = $records[0];

    expect($record->traceId)->toMatch('/^[0-9a-f]{32}$/')
        ->and($record->method)->toBe('GET')
        // The path only: a query can carry a secret.
        ->and($record->address)->toBe('/watched/members')
        ->and($record->panelClass)->toBe(WatchedPanel::class)
        ->and($record->pageClass)->toBe(CustomerListPage::class)
        ->and($record->block)->toBeNull()
        ->and($record->durationMs)->toBeGreaterThan(0.0)
        ->and($record->signedIn?->user->email)->toBe('ana@example.com')
        ->and($record->signedIn?->scopes)->not->toBe([])
        ->and($record->end)->toEqual(new Drawn)
        // The login that came before ended in a redirect, and waited for this page.
        ->and(array_map(static fn (RequestRecord $before): array => [$before->method, $before->address], $record->ledHere))->toBe([['POST', '/watched/login']])
        ->and(stepsOf($record))->toEqual([
            [Mark::class.':panel', MiddlewarePlace::Panel, new Passed],
            [RequireSession::class, MiddlewarePlace::Route, new Passed],
        ])
        // The block mounted while the page opened wrote in the record of the page.
        ->and($record->apiCalls)->toHaveCount(1)
        ->and($record->apiCalls[0]->source)->toBe(CustomerSource::class)
        ->and($record->apiCalls[0]->method)->toBe('GET')
        ->and($record->apiCalls[0]->path)->toBe('/customers')
        ->and($record->apiCalls[0]->status)->toBe(200)
        ->and($record->apiCalls[0]->tries)->toBe(1)
        ->and($record->apiCalls[0]->problem)->toBeNull();

    // Each plugin has its place at the foot, in the order the panel names them, and a plugin of a project drew in its own.
    expect($html)
        ->toContain('<div data-trama-plugin-footer="0"><p class="acme-support-code">')
        ->toContain("Quote the code {$record->traceId}.")
        ->toContain('<div data-trama-plugin-footer="1"></div>')
        ->toContain('<div data-trama-plugin-footer="2"><div');
});

it('asks each plugin once for each update of a block, and sends what it drew with the answer of that block', function (): void {
    watched();
    signInToWatched('ana@example.com');

    $members = watchedBlocksOf('/watched/members')[0];
    footersAsked();

    $response = sendWatchedUpdates([$members])->assertOk();
    $records = footersAsked();

    expect($records)->toHaveCount(1)
        ->and($records[0]->block)->toBe(CustomerTable::class)
        ->and($records[0]->pageClass)->toBe(CustomerListPage::class)
        ->and($records[0]->panelClass)->toBe(WatchedPanel::class)
        ->and($records[0]->method)->toBe('POST')
        ->and($records[0]->signedIn?->user->email)->toBe('ana@example.com')
        ->and(array_column($records[0]->apiCalls, 'path'))->toBe(['/customers']);

    // The plugin of a project shows nothing for an update, the one that only notes draws nothing: the debug plugin alone sends an entry.
    $sent = $response->json('components.0.effects.dispatches');

    expect($sent)->toHaveCount(1)
        ->and($sent[0]['name'])->toBe('trama-plugin-footer')
        ->and($sent[0]['params']['plugin'])->toBe(2)
        ->and($sent[0]['params']['html'])
        ->toContain('x-teleport.append="#trama-debug-newest"', 'Update of CustomerTable', $records[0]->traceId, '/customers')
        // It is one more entry, not another bar.
        ->not->toContain('trama-debug-bar');
});

it('gives each block of one request a record of its own: its middleware and its calls, and not the ones of another block', function (bool $vipFirst): void {
    watched();
    signInToWatched('ana@example.com');

    $vip = watchedBlocksOf('/watched/vip')[0];
    $members = watchedBlocksOf('/watched/members')[0];

    // The same browser, now somebody who may only read: the page of the few refuses them.
    signInToWatched('rui@example.com');
    footersAsked();

    $response = sendWatchedUpdates($vipFirst ? [$vip, $members] : [$members, $vip])->assertOk();
    $records = footersAsked();

    expect($records)->toHaveCount(2);

    [$ofVip, $ofMembers] = $vipFirst ? $records : array_reverse($records);
    [$refused, $updated] = $vipFirst ? [0, 1] : [1, 0];

    expect($ofVip->block)->toBe(GroupTable::class)
        ->and($ofVip->apiCalls)->toBe([])
        // The one that refused, and with what, and what comes after it, which never ran.
        ->and(stepsOf($ofVip))->toEqual([
            [Mark::class.':panel', MiddlewarePlace::Panel, new Passed],
            [OnlyWhoMayDelete::class, MiddlewarePlace::Route, new Refused(403)],
            // It never ran: the one before it answered.
            [RequireSession::class, MiddlewarePlace::Route, new NotReached],
        ])
        ->and($ofMembers->block)->toBe(CustomerTable::class)
        ->and(array_column($ofMembers->apiCalls, 'path'))->toBe(['/customers'])
        ->and(stepsOf($ofMembers))->toEqual([
            [Mark::class.':panel', MiddlewarePlace::Panel, new Passed],
            [RequireSession::class, MiddlewarePlace::Route, new Passed],
        ])
        // One request of the person, one trace id.
        ->and($ofVip->traceId)->toBe($ofMembers->traceId);

    // The debug panel says it of the refused block, and the block itself still says nothing of it.
    expect($response->json("components.{$refused}.effects.dispatches.0.params.html"))
        ->toContain('OnlyWhoMayDelete', 'Refused with 403', 'No call was made.')
        ->not->toContain('/customers')
        ->and($response->json("components.{$refused}.effects.html"))
        ->toContain('You have no access to this.')
        ->not->toContain('OnlyWhoMayDelete', '403')
        ->and($response->json("components.{$updated}.effects.dispatches.0.params.html"))
        ->toContain('/customers')
        ->not->toContain('OnlyWhoMayDelete', 'Refused');
})->with(['the refused block first' => true, 'the refused block last' => false]);

it('draws the debug panel at the foot of a page, closed, with the request, the middleware, who is signed in and the calls', function (): void {
    watched();
    signInToWatched('ana@example.com');
    footersAsked();

    $html = (string) $this->get('/watched/members')->assertOk()->getContent();
    $record = footersAsked()[0];

    expect($html)
        ->toContain('<div x-data class="trama-plugin-footers">')
        ->toContain('x-data="tramaDebugBar(50)"')
        ->toContain('GET /watched/members')
        ->toContain($record->traceId)
        ->toContain(WatchedPanel::class, CustomerListPage::class)
        ->toContain(e(Mark::class.':panel'), RequireSession::class, 'Passed')
        ->toContain('ana@example.com')
        ->toContain('CustomerSource', '/customers', '1 API call')
        // The line of the log of that call.
        ->toContain('<td>info</td>', '<td>api_call</td>', 'trace_id='.$record->traceId);
});

it('draws the debug panel on the screens Trama puts in a panel, and links to the gallery from there', function (): void {
    watched();
    footersAsked();

    $this->get('/watched/_trama/gallery/text-field')
        ->assertOk()
        ->assertSee('trama-debug-bar')
        ->assertSee('<a href="http://localhost/watched/_trama/gallery" class="trama-debug-gallery">Gallery</a>', escape: false);

    expect(footersAsked()[0]->pageClass)->toBeNull();
});

it('shows the way that led here after RequireSession sent the person to the login, once', function (): void {
    watched();

    $this->get('/watched/members')->assertRedirect('/watched/login?redirectTo=%2Fwatched%2Fmembers');

    expect(session()->get(LedHere::key(new WatchedPanel)))->toHaveCount(1);

    signInToWatched('ana@example.com');
    footersAsked();

    $html = (string) $this->get('/watched/members')->assertOk()->getContent();
    $record = footersAsked()[0];

    // The page that sent the person to the login, then the login itself.
    expect($record->ledHere)->toHaveCount(2)
        ->and($record->ledHere[0]->address)->toBe('/watched/members')
        ->and($record->ledHere[0]->end)->toEqual(new SentElsewhere('/watched/login'))
        ->and($record->ledHere[1]->address)->toBe('/watched/login')
        ->and($record->ledHere[1]->end)->toEqual(new SentElsewhere('/watched'))
        ->and($record->ledHere[1]->middleware)->toBe([])
        ->and(array_map(static fn ($call): array => [$call->method, $call->path, $call->status], $record->ledHere[1]->apiCalls))->toBe([['POST', '/auth/login', 200]])
        ->and($record->ledHere[0]->signedIn)->toBeNull()
        ->and($record->ledHere[0]->traceId)->not->toBe($record->traceId)
        ->and(stepsOf($record->ledHere[0]))->toEqual([
            [Mark::class.':panel', MiddlewarePlace::Panel, new Passed],
            [RequireSession::class, MiddlewarePlace::Route, new Redirected('/watched/login')],
        ])
        ->and($html)->toContain('Led here by a redirect', 'Redirected to /watched/login', 'Sent to /watched/login by the middleware RequireSession', 'Sent to /watched by the login', '/auth/login')->not->toContain('Redirected to /watched/login?')
        // Shown, and forgotten.
        ->and(session()->has(LedHere::key(new WatchedPanel)))->toBeFalse();

    $this->get('/watched/members')->assertOk()->assertDontSee('Led here by a redirect');

    expect(footersAsked()[0]->ledHere)->toBe([]);
});

it('shows the way that led here after a middleware of a project sent the person elsewhere', function (): void {
    watched();

    $this->get('/watched/moved')->assertRedirect('/watched/open');
    footersAsked();

    $this->get('/watched/open')->assertOk()->assertSee('Redirected to /watched/open');

    $record = footersAsked()[0];

    expect($record->ledHere)->toHaveCount(1)
        ->and($record->ledHere[0]->address)->toBe('/watched/moved')
        ->and($record->ledHere[0]->pageClass)->toBe(EmptyPage::class)
        // The middleware written after the one that answered never ran, and says so.
        ->and(stepsOf($record->ledHere[0]))->toEqual([
            [Mark::class.':panel', MiddlewarePlace::Panel, new Passed],
            [SendsToTheOpenPage::class, MiddlewarePlace::Route, new Redirected('/watched/open')],
            [Mark::class.':after', MiddlewarePlace::Route, new NotReached],
        ])
        ->and(session()->has(LedHere::key(new WatchedPanel)))->toBeFalse();
});

it('says it cannot tell which middleware sent the person away when the router ran two of them together', function (): void {
    watched();

    $this->get('/watched/crowded')->assertRedirect('/watched/open');
    footersAsked();

    $this->get('/watched/open')->assertOk()->assertSee('Unknown: it ran next to another one');

    expect(stepsOf(footersAsked()[0]->ledHere[0]))->toEqual([
        // The router ran the two of the route ahead of the one of the panel, and one of them answered: it never ran.
        [Mark::class.':panel', MiddlewarePlace::Panel, new NotReached],
        ['throttle:60,1', MiddlewarePlace::Route, new Unknown],
        [SendsAwayFirst::class, MiddlewarePlace::Route, new Unknown],
    ]);
});

it('records each answer for the update of a block: sent away, not reached, and what cannot be told', function (string $pageAddress, array $steps): void {
    watched();

    signInToWatched('ana@example.com');

    // Everybody may stay while the page hands out its block. Then the middleware sends them away again.
    config()->set('stay', true);
    $block = watchedBlocksOf('/watched'.$pageAddress)[0];
    config()->set('stay', false);
    footersAsked();

    $response = sendWatchedUpdates([$block])->assertOk();

    // An update that was sent away is never drawn: no plugin is asked, and its record waits for the next page.
    expect(footersAsked())->toBe([])
        ->and($response->json('components.0.effects.redirect'))->toBe('/watched/open');

    $this->get('/watched/open')->assertOk();

    $record = footersAsked()[0]->ledHere[0];

    expect($record->block)->not->toBeNull()
        ->and($record->method)->toBe('POST')
        ->and(stepsOf($record))->toEqual($steps);
})->with([
    'sent away, and what came after it not reached' => ['/away', fn (): array => [
        [Mark::class.':panel', MiddlewarePlace::Panel, new Passed],
        [SendsToTheOpenPage::class, MiddlewarePlace::Route, new Redirected('/watched/open')],
        [Mark::class.':after', MiddlewarePlace::Route, new NotReached],
    ]],
    'two run together, one of them sent away' => ['/crowded', fn (): array => [
        // The same story the page tells: the router ran the two of the route ahead of the one of the panel.
        [Mark::class.':panel', MiddlewarePlace::Panel, new NotReached],
        ['throttle:60,1', MiddlewarePlace::Route, new Unknown],
        [SendsAwayFirst::class, MiddlewarePlace::Route, new Unknown],
    ]],
]);

it('keeps every kind of answer through the session, and takes for nothing what does not have the shape of one', function (): void {
    $request = Request::create('/watched/open');
    $request->setLaravelSession(app('session')->driver());

    $steps = [
        new MiddlewareStep('a', MiddlewarePlace::Panel, new Passed),
        new MiddlewareStep('b', MiddlewarePlace::Resource, new Redirected('/watched/login')),
        new MiddlewareStep('c', MiddlewarePlace::Route, new Refused(429)),
        new MiddlewareStep('d', MiddlewarePlace::Route, new NotReached),
        new MiddlewareStep('e', MiddlewarePlace::Route, new Unknown),
    ];

    $record = new RequestRecord('4bf92f3577b34da6a3ce929d0e0e4736', 'GET', '/watched/moved', WatchedPanel::class, EmptyPage::class, null, 1.5, $steps, null, [], [], [], new SentElsewhere('/watched/open'));
    $ledHere = app(LedHere::class);

    $ledHere->keep($request, new WatchedPanel, $record);

    // What waits is plain values, and comes back as the same classes.
    expect($request->session()->get(LedHere::key(new WatchedPanel))[0]['middleware'][1]['answer'])->toBe(['kind' => 'redirected', 'to' => '/watched/login'])
        ->and($ledHere->take($request, new WatchedPanel))->toEqual([$record]);

    // A redirect with no address, a refusal with no status, a kind nobody knows: the record is not one.
    foreach ([['kind' => 'redirected'], ['kind' => 'refused', 'status' => '429'], ['kind' => 'skipped'], 'passed'] as $answer) {
        $ledHere->keep($request, new WatchedPanel, $record);

        $waiting = $request->session()->get(LedHere::key(new WatchedPanel));
        $waiting[0]['middleware'][0]['answer'] = $answer;
        $request->session()->put(LedHere::key(new WatchedPanel), $waiting);

        expect($ledHere->take($request, new WatchedPanel))->toBe([]);
    }
});

it('keeps only the last redirects that led here, never a history', function (): void {
    watched();

    // Three redirects from one page, then five from another: the first three are dropped.
    foreach (['/watched/crowded', '/watched/crowded', '/watched/crowded', ...array_fill(0, 5, '/watched/moved')] as $address) {
        $this->get($address)->assertRedirect();
    }

    footersAsked();
    $this->get('/watched/open')->assertOk();

    expect(array_column(footersAsked()[0]->ledHere, 'address'))->toBe([
        '/watched/moved', '/watched/moved', '/watched/moved', '/watched/moved', '/watched/moved',
    ]);
});

it('puts a marker in front of each middleware of a watched panel, and tells which one answered whatever the router moved', function (): void {
    watched();

    $routes = collect(Route::getRoutes()->getRoutes())->keyBy(fn ($route) => $route->uri());

    expect($routes['watched/vip']->gatherMiddleware())->toBe([
        'web', FindsTheSession::class,
        NotesTheStep::class.':0', Mark::class.':panel',
        NotesTheStep::class.':1', OnlyWhoMayDelete::class,
        NotesTheStep::class.':2', RequireSession::class,
    ])
        // What was declared is still written apart, as it was declared.
        ->and($routes['watched/vip']->getAction('trama_middleware'))->toBe([Mark::class.':panel', OnlyWhoMayDelete::class, RequireSession::class])
        ->and($routes['watched/vip']->getAction('trama_middleware_places'))->toBe(['panel', 'route', 'route'])
        ->and($routes['watched/login']->gatherMiddleware())->toBe(['web']);
});

it('never puts the token on the screen, in a record or in the session of Laravel', function (): void {
    watched();
    plantAToken();
    footersAsked();

    // A page that opens, with a call to the API made with the token.
    $html = (string) $this->get('/watched/members')->assertOk()->getContent();
    $block = watchedBlocksOf('/watched/members')[0];

    // The update of a block.
    $update = (string) sendWatchedUpdates([$block])->assertOk()->getContent();

    // A redirect that waits in the session, made by somebody signed in, and the page that shows it.
    $this->get('/watched/moved')->assertRedirect('/watched/open');

    $waiting = serialize(session()->all());
    $after = (string) $this->get('/watched/open')->assertOk()->getContent();
    $records = footersAsked();

    expect($records)->toHaveCount(4)
        ->and($records[3]->ledHere[0]->signedIn?->user->name)->toBe('Ana Souza')
        ->and($html)->toContain('Ana Souza', 'trama-debug-bar')->not->toContain(PLANTED_TOKEN)
        ->and($update)->toContain('trama-plugin-footer')->not->toContain(PLANTED_TOKEN)
        ->and($after)->toContain('Led here by a redirect')->not->toContain(PLANTED_TOKEN)
        ->and($waiting)->toContain('led-here', 'SendsToTheOpenPage', 'Ana Souza')->not->toContain(PLANTED_TOKEN)
        ->and(serialize($records))->toContain('Ana Souza')->not->toContain(PLANTED_TOKEN)
        ->and(var_export($records, true))->not->toContain(PLANTED_TOKEN);
});

it('draws nothing of the debug panel outside debug mode, and costs the route nothing', function (): void {
    config()->set('app.debug', false);
    watched();
    signInToWatched('ana@example.com');

    $routes = collect(Route::getRoutes()->getRoutes())->keyBy(fn ($route) => $route->uri());

    expect($routes['watched/vip']->gatherMiddleware())->toBe(['web', FindsTheSession::class, Mark::class.':panel', OnlyWhoMayDelete::class, RequireSession::class]);

    $html = (string) $this->get('/watched/members')->assertOk()->getContent();

    // The other plugins of the panel still draw: only the debug plugin is silent.
    expect($html)->toContain('acme-support-code', '<div data-trama-plugin-footer="2"></div>')->not->toContain('trama-debug');

    $block = watchedBlocksOf('/watched/members')[0];

    expect(sendWatchedUpdates([$block])->assertOk()->json('components.0.effects.dispatches'))->toBeNull();

    // And nothing waits in the session.
    $this->get('/watched/moved')->assertRedirect('/watched/open');

    expect(session()->has(LedHere::key(new WatchedPanel)))->toBeFalse();
});

it('draws nothing of the debug panel when the environment turns it off', function (): void {
    $_ENV['TRAMA_DEBUG_PANEL'] = 'false';

    watched();
    signInToWatched('ana@example.com');

    $routes = collect(Route::getRoutes()->getRoutes())->keyBy(fn ($route) => $route->uri());

    expect($routes['watched/vip']->gatherMiddleware())->toBe(['web', FindsTheSession::class, Mark::class.':panel', OnlyWhoMayDelete::class, RequireSession::class]);

    $this->get('/watched/members')->assertOk()->assertSee('acme-support-code')->assertDontSee('trama-debug');
    $this->get('/watched/moved')->assertRedirect('/watched/open');

    expect(session()->has(LedHere::key(new WatchedPanel)))->toBeFalse();
});

it('draws nothing at the foot of a panel that names no plugin, in debug mode too', function (): void {
    Route::middleware('web')->group(ShopPanel::routes());

    $this->post('/shop/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $routes = collect(Route::getRoutes()->getRoutes())->keyBy(fn ($route) => $route->uri());

    expect($routes['shop/customers']->gatherMiddleware())->toBe(['web', FindsTheSession::class, RequireSession::class]);

    $html = (string) $this->get('/shop/customers')->assertOk()->getContent();

    expect($html)->not->toContain('trama-plugin-footer', 'trama-debug');

    preg_match('/wire:snapshot="([^"]+)"/', $html, $found);

    expect(sendWatchedUpdates([html_entity_decode($found[1], ENT_QUOTES)])->assertOk()->json('components.0.effects.dispatches'))->toBeNull();
});

it('lets a project write a plugin with footer() alone', function (): void {
    $record = aRecording()->record([]);

    $footer = (new SupportCodePlugin)->footer($record);

    expect(view($footer->view, ['data' => $footer->data])->render())->toContain('Need help? Quote the code 4bf92f3577b34da6a3ce929d0e0e4736.');
});

it('makes its own trace id, whatever traceparent the browser sends, on a page and on the update of a block', function (): void {
    watched();
    signInToWatched('ana@example.com');

    $sent = '00-0af7651916cd43dd8448eb211c80319c-b7ad6b7169203331-01';

    $block = watchedBlocksOf('/watched/members')[0];
    footersAsked();

    $this->get('/watched/members', ['traceparent' => $sent])->assertOk();
    sendWatchedUpdates([$block], ['traceparent' => $sent])->assertOk();

    $records = footersAsked();

    expect($records)->toHaveCount(2);

    foreach ($records as $record) {
        expect($record->traceId)->toMatch('/^[0-9a-f]{32}$/')->not->toBe('0af7651916cd43dd8448eb211c80319c');
    }
});

it('keeps only the path of the address a middleware sent the person to, never its query', function (): void {
    watched();

    $this->get('/watched/handed')->assertRedirect();

    $waiting = serialize(session()->all());
    footersAsked();

    $html = (string) $this->get('/watched/open')->assertOk()->getContent();
    $record = footersAsked()[0];

    expect(stepsOf($record->ledHere[0])[1])->toEqual([SendsWithAToken::class, MiddlewarePlace::Route, new Redirected('/continue')])
        ->and($html)->toContain('Redirected to /continue')
        ->and($waiting)->toContain('led-here')->not->toContain(SendsWithAToken::TOKEN)
        ->and(serialize($record))->not->toContain(SendsWithAToken::TOKEN)
        ->and($html)->not->toContain(SendsWithAToken::TOKEN);
});
