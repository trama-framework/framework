<?php

declare(strict_types=1);

use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Trama\Data\Session;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Page\PageOverHost;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\Pages\CountingBlock;
use Trama\Tests\Fixtures\Pages\CustomerListPage;
use Trama\Tests\Fixtures\Pages\GroupListPage;
use Trama\Tests\Fixtures\Pages\OfficePanel;
use Trama\Tests\Fixtures\Pages\ShopPanel;

/*
 * A block is a component of its own: its updates go to the address of
 * Livewire, not to the route of its page, and one request can carry blocks of
 * several panels. These tests keep each block with the session of its own
 * panel, and with no model in what it keeps between requests.
 */

beforeEach(function (): void {
    config()->set('app.debug', false);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(ShopPanel::routes());
    Route::middleware('web')->group(OfficePanel::routes());

    Livewire::component('counting-block', CountingBlock::class);
});

function signedInTo(string $panel, string $email): Session
{
    test()->post("/{$panel}/login", ['email' => $email, 'password' => 'trama-demo'])->assertRedirect();

    return app(PanelSessions::class)->opened(session(PanelSessions::key($panel))) ?? throw new LogicException('Nobody was signed in.');
}

/**
 * The snapshots of the components of a page, as the browser holds them.
 *
 * @return list<string>
 */
function snapshotsOf(string $html): array
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $found);

    $snapshots = array_map(static fn (string $snapshot): string => html_entity_decode($snapshot, ENT_QUOTES), $found[1]);

    // The place of a page opened over this one is on every page, and is no block.
    return array_values(array_filter($snapshots, static fn (string $snapshot): bool => json_decode($snapshot, true)['memo']['name'] !== PageOverHost::NAME));
}

/**
 * One request to the address of Livewire, carrying the update of each
 * component, as the browser sends them together.
 *
 * @param  list<string>  $snapshots
 * @param  list<array{method: string, params: list<mixed>}>  $calls
 */
function updateTogether(array $snapshots, array $calls = [['method' => '$refresh', 'params' => []]]): TestResponse
{
    // The same visitor: the session of Laravel is found by its cookie, as in a browser.
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => array_map(static fn (string $snapshot): array => ['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => $calls], $snapshots),
    ], ['X-Livewire' => '1']);
}

it('never uses the session of another panel when blocks of two panels are updated in one request', function (bool $shopFirst): void {
    $ana = signedInTo('shop', DemoApi::EVERYTHING);
    $rui = signedInTo('office', DemoApi::READ_ONLY);

    $shop = snapshotsOf((string) $this->get('/shop/customers')->getContent());
    $office = snapshotsOf((string) $this->get('/office')->getContent());

    expect($shop)->toHaveCount(1)->and($office)->toHaveCount(2)->and($ana->token)->not->toBe($rui->token);

    $sent = [];

    Event::listen(function (RequestSending $event) use (&$sent): void {
        $sent[(string) parse_url($event->request->url(), PHP_URL_PATH)][] = str_replace('Bearer ', '', $event->request->header('Authorization')[0] ?? '');
    });

    $response = updateTogether($shopFirst ? [$shop[0], $office[0], $office[1]] : [$office[0], $shop[0], $office[1]])->assertOk();

    expect($response->json('components'))->toHaveCount(3)
        ->and($sent)->toBe($shopFirst
            ? ['/customers' => [$ana->token], '/groups' => [$rui->token, $rui->token]]
            : ['/groups' => [$rui->token, $rui->token], '/customers' => [$ana->token]]);
})->with(['the shop first' => true, 'the office first' => false]);

it('sends a block without a session to the login of its own panel, to come back to its page, and asks the API nothing', function (): void {
    signedInTo('shop', DemoApi::EVERYTHING);
    signedInTo('office', DemoApi::READ_ONLY);

    $shop = snapshotsOf((string) $this->get('/shop/customers')->getContent());
    $office = snapshotsOf((string) $this->get('/office')->getContent());

    // The person signed out of the shop in another tab. The office is untouched.
    session()->forget(PanelSessions::key('shop'));
    session()->save();

    $sent = [];

    Event::listen(function (RequestSending $event) use (&$sent): void {
        $sent[] = (string) parse_url($event->request->url(), PHP_URL_PATH);
    });

    $response = updateTogether([$shop[0], $office[0]])->assertOk();

    expect($response->json('components.0.effects.redirect'))->toBe('http://localhost/shop/login?redirectTo=%2Fshop%2Fcustomers')
        ->and($response->json('components.0.effects.html'))->toBeNull()
        ->and($response->json('components.1.effects.redirect'))->toBeNull()
        ->and($response->json('components.1.effects.html'))->toContain('Retail')
        ->and($sent)->toBe(['/groups']);
});

it('sends a block whose token ended to the login', function (): void {
    $session = signedInTo('shop', DemoApi::EVERYTHING);

    $shop = snapshotsOf((string) $this->get('/shop/customers')->getContent());

    session()->put(PanelSessions::key('shop'), app(PanelSessions::class)->sealed(
        new Session($session->token, new DateTimeImmutable('-1 minute'), $session->user, $session->scopes),
    ));
    session()->save();

    expect(updateTogether($shop)->assertOk()->json('components.0.effects.redirect'))->toBe('http://localhost/shop/login?redirectTo=%2Fshop%2Fcustomers');
});

it('guards a block mounted anywhere that is not its own page with the middleware of its page', function (): void {
    // A view of the project places a block of a guarded page at an address of its own, and of another page.
    Route::middleware('web')->get('/elsewhere', fn (): string => Blade::render('@livewire("counting-block", ["panelClass" => $panelClass, "pageClass" => $pageClass])', ['panelClass' => ShopPanel::class, 'pageClass' => CustomerListPage::class]));
    Route::middleware('web')->get('/shop/reports/also', fn (): string => Blade::render('@livewire("counting-block", ["panelClass" => $panelClass, "pageClass" => $pageClass])', ['panelClass' => ShopPanel::class, 'pageClass' => CustomerListPage::class]))
        ->defaults('panelClass', ShopPanel::class)
        ->defaults('pageClass', GroupListPage::class);

    $this->get('/elsewhere')->assertRedirect('/shop/login?redirectTo=%2Fshop%2Fcustomers');
    $this->get('/shop/reports/also')->assertRedirect('/shop/login?redirectTo=%2Fshop%2Fcustomers');

    signedInTo('shop', DemoApi::EVERYTHING);

    $this->get('/elsewhere')->assertOk()->assertSee('Counted 0');
});

it('runs nothing the browser asked of a block that has no session', function (): void {
    signedInTo('shop', DemoApi::EVERYTHING);

    Route::middleware('web')->get('/counting', fn (): string => Blade::render('@livewire("counting-block", ["panelClass" => $panelClass, "pageClass" => $pageClass])', ['panelClass' => ShopPanel::class, 'pageClass' => CustomerListPage::class]));

    $snapshot = snapshotsOf((string) $this->get('/counting')->assertSee('Counted 0')->getContent())[0];

    $counted = updateTogether([$snapshot], [['method' => 'add', 'params' => []]])->assertOk();

    expect(json_decode($counted->json('components.0.snapshot'), true)['data']['count'])->toBe(1);

    session()->forget(PanelSessions::key('shop'));
    session()->save();

    $refused = updateTogether([$snapshot], [['method' => 'add', 'params' => []]])->assertOk();

    expect(json_decode($refused->json('components.0.snapshot'), true)['data']['count'])->toBe(0)
        ->and($refused->json('components.0.effects.redirect'))->toBe('http://localhost/shop/login?redirectTo=%2Fshop%2Fcustomers')
        ->and($refused->json('components.0.effects.html'))->toBeNull();
});

it('sends the person to the login when the API refuses the token of a block', function (): void {
    signedInTo('shop', DemoApi::EVERYTHING);

    $shop = snapshotsOf((string) $this->get('/shop/customers')->getContent());

    // Every session of the API ends: the token the panel keeps is refused from now on.
    DemoApi::reset();

    expect(updateTogether($shop)->assertOk()->json('components.0.effects.redirect'))->toBe('http://localhost/shop/login?redirectTo=%2Fshop%2Fcustomers')
        ->and(session(PanelSessions::key('shop')))->toBeNull();

    signedInTo('shop', DemoApi::EVERYTHING);
    DemoApi::reset();

    // The same when the page is being opened: the block is mounted, and refused.
    $this->get('/shop/customers')->assertRedirect('/shop/login?redirectTo=%2Fshop%2Fcustomers');
});

it('goes on with the token another request exchanged, when the API refuses the old one', function (): void {
    $old = signedInTo('shop', DemoApi::EVERYTHING);

    $shop = snapshotsOf((string) $this->get('/shop/customers')->getContent());

    // Another request of the same person exchanged the token, and left the new one where this one finds it.
    $new = DemoApi::signIn(DemoApi::EVERYTHING);
    Cache::put('trama:renewed:'.hash('sha256', session()->getId()).':shop', app(PanelSessions::class)->sealed($new), 60);

    Http::fake(function (Request $request) use ($old) {
        return $request->header('Authorization')[0] === "Bearer {$old->token}"
            ? Http::response(['message' => 'Unauthenticated.'], 401)
            : null;
    });

    $response = updateTogether($shop)->assertOk();

    expect($response->json('components.0.effects.redirect'))->toBeNull()
        ->and($response->json('components.0.effects.html'))->toContain('Ada Lovelace')
        ->and(app(PanelSessions::class)->opened(session(PanelSessions::key('shop')))?->token)->toBe($new->token);
});

it('keeps in the state of a table block the panel, the page, its route, the table and what it asked for, and no model', function (): void {
    signedInTo('shop', DemoApi::EVERYTHING);

    $html = (string) $this->get('/shop/customers')->assertSee('Ada Lovelace')->getContent();
    $snapshot = snapshotsOf($html)[0];

    expect(json_decode($snapshot, true)['data'])->toEqual([
        'panelClass' => ShopPanel::class,
        'pageClass' => CustomerListPage::class,
        'pageRoute' => 'shop/customers',
        // Its place among the blocks of its page: the table, its title, its alignment and its parent are asked of the page by it.
        'position' => 0,
        'addressPrefix' => '',
        'page' => 1,
        'cursor' => null,
        'sortedBy' => null,
        'sortedDescending' => false,
        'cursorIsFromTheAddress' => false,
        // The size of a page the person chose: none, the table gives it.
        'size' => null,
        // The value of each filter the table declares: this one declares none.
        'filters' => [[], ['s' => 'arr']],
        // The values of the address, the reference it shares: none.
        'routeValues' => [[], ['s' => 'arr']],
        'reference' => '',
        'waiting' => false,
        // On the page the address opened, opened by no block under it.
        'layer' => '',
        'opener' => -1,
        // No action is being asked, and nothing was typed for one.
        'acting' => null,
        'actionData' => [[], ['s' => 'arr']],
    ])->and($snapshot)->not->toContain('Ada Lovelace', 'ada.lovelace@example.com', 'Lisbon');

    // And after an update, which is when a block would be tempted to keep what it read.
    $updated = updateTogether([$snapshot])->assertOk()->json('components.0.snapshot');

    expect(json_decode($updated, true)['data'])->toEqual(json_decode($snapshot, true)['data'])
        ->and($updated)->not->toContain('Ada Lovelace', 'ada.lovelace@example.com', 'Lisbon');
});

it('refuses a change of the panel, of the page, of its route or of the table sent by the browser', function (string $property, string $value): void {
    signedInTo('shop', DemoApi::EVERYTHING);
    signedInTo('office', DemoApi::READ_ONLY);

    $shop = snapshotsOf((string) $this->get('/shop/customers')->getContent());

    $this->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $shop[0], 'updates' => [$property => $value], 'calls' => []]],
    ], ['X-Livewire' => '1'])->assertStatus(419);
})->with([
    'the panel' => ['panelClass', OfficePanel::class],
    'the page' => ['pageClass', GroupListPage::class],
    'the route' => ['pageRoute', 'shop/reports/groups'],
    'its place' => ['position', '1'],
]);
