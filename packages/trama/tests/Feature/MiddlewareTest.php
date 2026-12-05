<?php

declare(strict_types=1);

use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Trama\Screen\Auth\CurrentSession;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Block\PageGuard;
use Trama\Screen\Http\FindsTheSession;
use Trama\Screen\Page\WelcomePage;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\Guards\Mark;
use Trama\Tests\Fixtures\Guards\OnlyWhoMayDelete;
use Trama\Tests\Fixtures\Guards\WritesItsPlace;
use Trama\Tests\Fixtures\Pages\CountingBlock;
use Trama\Tests\Fixtures\Pages\CustomerListPage;
use Trama\Tests\Fixtures\Pages\DeskPanel;
use Trama\Tests\Fixtures\Pages\EmptyPage;
use Trama\Tests\Fixtures\Pages\MixedPanel;
use Trama\Tests\Fixtures\Pages\OpenPage;
use Trama\Tests\Fixtures\Pages\PickyPage;
use Trama\Tests\Fixtures\Pages\TwinPanel;
use Trama\Tests\Fixtures\Pages\VipPage;
use Trama\Tests\Fixtures\Pages\WrongPanel;

/*
 * What guards a page is middleware, named where the route is written: on the
 * panel, on the resource, on the route. A page nobody guards is open. And the
 * same middleware guards every update of the blocks of that page, which does
 * not pass through its route.
 */

beforeEach(function (): void {
    config()->set('app.debug', false);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(MixedPanel::routes());
});

function signInToMixed(string $email): void
{
    test()->post('/mixed/login', ['email' => $email, 'password' => 'trama-demo'])->assertRedirect();
}

/** @return list<string> */
function blocksOf(string $address): array
{
    preg_match_all('/wire:snapshot="([^"]+)"/', (string) test()->get($address)->assertOk()->getContent(), $found);

    return array_map(static fn (string $snapshot): string => html_entity_decode($snapshot, ENT_QUOTES), $found[1]);
}

/**
 * @param  list<string>  $snapshots
 * @param  array<string, string>  $headers
 */
function updateBlocks(array $snapshots, array $headers = []): TestResponse
{
    return test()->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => array_map(static fn (string $snapshot): array => ['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['method' => '$refresh', 'params' => []]]], $snapshots),
    ], ['X-Livewire' => '1', ...$headers]);
}

/** @return list<string> the paths the API was asked for, from now on */
function askedOfTheApi(): ArrayObject
{
    $asked = new ArrayObject;

    Event::listen(function (RequestSending $event) use ($asked): void {
        $asked[] = (string) parse_url($event->request->url(), PHP_URL_PATH);
    });

    return $asked;
}

function refusalOf(WrongPanel $panel): string
{
    app()->bind(WrongPanel::class, fn (): WrongPanel => $panel);

    try {
        Route::middleware('web')->group(WrongPanel::routes());
    } catch (LogicException $refused) {
        return $refused->getMessage();
    }

    return 'It was not refused.';
}

it('adds up the middleware of the panel, of the resource and of the route, in that order', function (): void {
    $routes = collect(Route::getRoutes()->getRoutes())->keyBy(fn ($route) => $route->uri());

    expect($routes['mixed/vip']->getAction('trama_middleware'))->toBe([Mark::class.':panel', Mark::class.':resource', Mark::class.':route', OnlyWhoMayDelete::class, RequireSession::class])
        ->and($routes['mixed/members']->getAction('trama_middleware'))->toBe([Mark::class.':panel', RequireSession::class])
        ->and($routes['mixed/open']->getAction('trama_middleware'))->toBe([Mark::class.':panel']);

    signInToMixed('ana@example.com');
    config()->set('seen', []);

    $this->get('/mixed/vip')->assertOk();

    expect(array_column(config('seen'), 'mark'))->toBe(['panel', 'resource', 'route']);
});

it('hands the router the declared middleware as middleware of the route, after the step that finds the session', function (): void {
    $routes = collect(Route::getRoutes()->getRoutes())->keyBy(fn ($route) => $route->uri());

    expect($routes['mixed/vip']->gatherMiddleware())->toBe(['web', FindsTheSession::class, Mark::class.':panel', Mark::class.':resource', Mark::class.':route', OnlyWhoMayDelete::class, RequireSession::class])
        ->and($routes['mixed/open']->gatherMiddleware())->toBe(['web', FindsTheSession::class, Mark::class.':panel'])
        ->and($routes['mixed/login']->gatherMiddleware())->toBe(['web']);
});

it('finds the session before anything declared, whatever the priorities of the application say', function (): void {
    // A project gave one of its guards a priority, ahead of where bindings are replaced. The router moves it up.
    $router = app('router');
    array_splice($router->middlewarePriority, (int) array_search(SubstituteBindings::class, $router->middlewarePriority, true), 0, [OnlyWhoMayDelete::class]);

    expect(refusalOf(new WrongPanel(pages: fn (RouteFactory $route): array => [
        $route->page('/', EmptyPage::class)->middleware(['throttle:60,1', OnlyWhoMayDelete::class, RequireSession::class]),
    ])))->toBe('It was not refused.');

    $run = array_map(
        static fn (mixed $middleware): string => is_string($middleware) ? explode(':', $middleware)[0] : 'a closure',
        $router->gatherRouteMiddleware(collect(Route::getRoutes()->getRoutes())->keyBy(fn ($route) => $route->uri())['wrong']),
    );

    expect(array_search(FindsTheSession::class, $run, true))
        ->toBeGreaterThan(array_search(StartSession::class, $run, true))
        ->toBeLessThan(array_search(ThrottleRequests::class, $run, true))
        ->toBeLessThan(array_search(OnlyWhoMayDelete::class, $run, true))
        ->toBeLessThan(array_search(RequireSession::class, $run, true));

    // And it works: the guard that was moved up still knows who is signed in.
    $this->post('/wrong/login', ['email' => 'rui@example.com', 'password' => 'trama-demo']);
    $this->get('/wrong')->assertForbidden();
});

it('says so when a middleware asks who is signed in before that can be known', function (): void {
    // Around the panel, and ahead of the session of Laravel: nothing can be known there yet.
    Route::middleware([OnlyWhoMayDelete::class, 'web'])->group(DeskPanel::routes());

    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/desk/customers'))
        ->toThrow(LogicException::class, 'CurrentSession::from() was asked who is signed in before Trama found it');

    // Where no panel of Trama finds a session, the answer is nobody.
    expect(CurrentSession::from(Request::create('/elsewhere')))->toBeNull();
});

it('lets Laravel tell a declared middleware that the answer was sent', function (): void {
    signInToMixed('ana@example.com');
    config()->set('terminated', []);

    $this->get('/mixed/open')->assertOk();

    expect(config('terminated'))->toBe(['mixed/open']);
});

it('runs the middleware of a page once when the page opens with its block, and once more for each update of the block', function (): void {
    signInToMixed('ana@example.com');
    config()->set('seen', []);

    $vip = blocksOf('/mixed/vip')[0];

    expect(array_column(config('seen'), 'mark'))->toBe(['panel', 'resource', 'route']);

    updateBlocks([$vip])->assertOk();

    expect(array_column(config('seen'), 'mark'))->toBe(['panel', 'resource', 'route', 'panel', 'resource', 'route']);

    updateBlocks([$vip])->assertOk();

    expect(config('seen'))->toHaveCount(9);
});

it('leaves out, on the page and on the update of its block, a middleware a test of the project took away', function (): void {
    signInToMixed('ana@example.com');
    $vipOfAna = blocksOf('/mixed/vip')[0];

    signInToMixed('rui@example.com');

    $this->get('/mixed/vip')->assertForbidden();
    expect(updateBlocks([$vipOfAna])->assertOk()->json('components.0.effects.html'))->toContain('You have no access to this.');

    $this->withoutMiddleware(OnlyWhoMayDelete::class);

    $vip = blocksOf('/mixed/vip')[0];

    expect(updateBlocks([$vip])->assertOk()->json('components.0.effects.html'))->toContain('Retail');
});

it('takes a closure in the list, on the page and on the update of a block', function (): void {
    expect(refusalOf(new WrongPanel(login: false, pages: fn (RouteFactory $route): array => [
        $route->page('/picky', PickyPage::class)->middleware([
            function (Request $request, Closure $next) {
                config()->set('closures', config('closures', 0) + 1);

                return $next($request);
            },
        ]),
    ])))->toBe('It was not refused.');

    $picky = blocksOf('/wrong/picky')[0];

    expect(config('closures'))->toBe(1);

    updateBlocks([$picky])->assertOk();

    expect(config('closures'))->toBe(2);
});

it('passes on the parameters of a middleware of Laravel, as Laravel would', function (): void {
    config()->set('cache.default', 'array');

    expect(refusalOf(new WrongPanel(login: false, pages: fn (RouteFactory $route): array => [
        $route->page('/slow-down', EmptyPage::class)->middleware(['throttle:2,1']),
    ])))->toBe('It was not refused.');

    $this->get('/wrong/slow-down')->assertOk()->assertHeader('X-RateLimit-Limit', '2')->assertHeader('X-RateLimit-Remaining', '1');
    $this->get('/wrong/slow-down')->assertOk()->assertHeader('X-RateLimit-Remaining', '0');
    $this->get('/wrong/slow-down')->assertStatus(429);
});

it('tells a middleware written before RequireSession who is signed in, on the page and on the update of a block', function (): void {
    signInToMixed('ana@example.com');
    config()->set('seen', []);

    $vip = blocksOf('/mixed/vip')[0];

    // The marks are written before RequireSession in the list: panel, resource, route.
    expect(array_column(config('seen'), 'who'))->toBe(['Ana Souza', 'Ana Souza', 'Ana Souza']);

    config()->set('seen', []);
    updateBlocks([$vip])->assertOk();

    expect(array_column(config('seen'), 'who'))->toBe(['Ana Souza', 'Ana Souza', 'Ana Souza']);
});

it('tells it nobody is signed in when nobody is, and RequireSession after it sends to the login', function (): void {
    signInToMixed('ana@example.com');
    $vip = blocksOf('/mixed/vip')[0];

    session()->forget(PanelSessions::key('mixed'));
    session()->save();
    config()->set('seen', []);

    $this->get('/mixed/vip')->assertRedirect('/mixed/login?redirectTo=%2Fmixed%2Fvip');

    expect(array_column(config('seen'), 'who'))->toBe([null, null, null]);

    config()->set('seen', []);

    expect(updateBlocks([$vip])->assertOk()->json('components.0.effects.redirect'))->toBe('http://localhost/mixed/login?redirectTo=%2Fmixed%2Fvip')
        ->and(array_column(config('seen'), 'who'))->toBe([null, null, null]);
});

it('opens a page nobody guards without a session, with a context that has nobody', function (): void {
    $this->get('/mixed/open')
        ->assertOk()
        ->assertSee('Open to nobody in particular')
        ->assertDontSee('trama-user-menu-trigger');
});

it('has an open page and a guarded page in one panel', function (): void {
    $this->get('/mixed/members')->assertRedirect('/mixed/login?redirectTo=%2Fmixed%2Fmembers');
    $this->get('/mixed/open')->assertOk();

    signInToMixed('ana@example.com');

    $this->get('/mixed/members')->assertOk()->assertSee('Customers of Ana Souza')->assertSee('trama-user-menu-trigger');

    // An open page knows who is signed in to the panel, when somebody is.
    $this->get('/mixed/open')->assertOk()->assertSee('Open to Ana Souza')->assertSee('trama-user-menu-trigger');
});

it('lets a panel with no login have pages, all of them open', function (): void {
    expect(refusalOf(new WrongPanel(login: false, pages: fn (RouteFactory $route): array => [
        $route->page('/', WelcomePage::class),
        $route->page('/open', OpenPage::class),
    ])))->toBe('It was not refused.');

    $this->get('/wrong/open')->assertOk()->assertSee('Open to nobody in particular');
    $this->get('/wrong/login')->assertNotFound();
});

it('refuses RequireSession in a panel that has no login, wherever it was written', function (WrongPanel $panel): void {
    expect(refusalOf($panel))
        ->toContain('asks for a session with RequireSession', 'has no login', 'authenticator()');
})->with([
    'on the panel' => [fn () => new WrongPanel(login: false, middleware: [RequireSession::class], pages: fn (RouteFactory $route): array => [$route->page('/', EmptyPage::class)])],
    'on a route' => [fn () => new WrongPanel(login: false, pages: fn (RouteFactory $route): array => [$route->page('/', EmptyPage::class)->middleware([RequireSession::class])])],
    'on a panel with no page, where it would guard the gallery' => [fn () => new WrongPanel(login: false, middleware: [RequireSession::class])],
]);

it('says what a page that reads an API needs, when nobody guards it', function (): void {
    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/mixed/open-table'))
        ->toThrow(Exception::class, 'reads an API, and nobody is signed in there. Add RequireSession to the middleware of the route of the page');
});

it('stops a page with a middleware of the project', function (): void {
    signInToMixed('rui@example.com');

    $this->get('/mixed/vip')->assertForbidden();
    $this->get('/mixed/members')->assertOk();
});

it('stops alone the block its middleware refuses, and updates the other block of the same request, whichever comes first', function (bool $vipFirst): void {
    signInToMixed('ana@example.com');

    $vip = blocksOf('/mixed/vip')[0];
    $members = blocksOf('/mixed/members')[0];

    // Both pass for whoever may delete.
    $asked = askedOfTheApi();
    updateBlocks($vipFirst ? [$vip, $members] : [$members, $vip])->assertOk();
    expect($asked->getArrayCopy())->toEqualCanonicalizing(['/groups', '/customers']);

    // The same browser, now somebody who may only read: the members page is theirs, the other is not.
    signInToMixed('rui@example.com');

    $asked = askedOfTheApi();
    $response = updateBlocks($vipFirst ? [$vip, $members] : [$members, $vip])->assertOk();

    [$refused, $updated] = $vipFirst ? [0, 1] : [1, 0];

    expect($response->json("components.{$refused}.effects.html"))
        ->toContain('You have no access to this.')
        ->not->toContain('Retail', '403', 'Forbidden', 'OnlyWhoMayDelete', 'Only for whoever may delete customers')
        ->and($response->json("components.{$refused}.effects.redirect"))->toBeNull()
        ->and($response->json("components.{$updated}.effects.html"))->toContain('Ada Lovelace')
        // The block that was refused asked the API nothing, and keeps the state it had: its panel, its page, its table.
        ->and($asked->getArrayCopy())->toBe(['/customers'])
        ->and(json_decode($response->json("components.{$refused}.snapshot"), true)['data'])->toEqual(json_decode($vip, true)['data'])
        ->and($response->json("components.{$refused}.snapshot"))->not->toContain('Retail');
})->with(['the refused block first' => true, 'the refused block last' => false]);

it('stops alone the block of a page that was asked for too often, and updates the other', function (bool $limitedFirst): void {
    $limited = blocksOf('/mixed/limited')[0];
    $picky = blocksOf('/mixed/picky')[0];

    // Opening the page was the first time, this is the second: still within the limit of two.
    expect(updateBlocks([$limited])->assertOk()->json('components.0.effects.html'))->toContain('Hello, whoever you are');

    $response = updateBlocks($limitedFirst ? [$limited, $picky] : [$picky, $limited])->assertOk();

    [$refused, $updated] = $limitedFirst ? [0, 1] : [1, 0];

    expect($response->json("components.{$refused}.effects.html"))
        ->toContain('You have no access to this.')
        ->not->toContain('Hello', '429', 'Too Many')
        ->and($response->json("components.{$updated}.effects.html"))->toContain('Hello, whoever you are');
})->with(['the limited block first' => true, 'the limited block last' => false]);

it('runs nothing the browser asked of a block its middleware refused, and says so in the language of the application', function (): void {
    Livewire::component('counting-block', CountingBlock::class);

    Route::middleware('web')->get('/elsewhere', fn (): string => Blade::render('@livewire("counting-block", ["panelClass" => $panelClass, "pageClass" => $pageClass])', ['panelClass' => MixedPanel::class, 'pageClass' => VipPage::class]));

    signInToMixed('ana@example.com');

    $block = blocksOf('/elsewhere')[0];
    $add = fn (): TestResponse => $this->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => $block, 'updates' => (object) [], 'calls' => [['method' => 'add', 'params' => []]]]],
    ], ['X-Livewire' => '1']);

    expect(json_decode($add()->assertOk()->json('components.0.snapshot'), true)['data']['count'])->toBe(1);

    signInToMixed('rui@example.com');

    $refused = $add()->assertOk();

    expect(json_decode($refused->json('components.0.snapshot'), true)['data']['count'])->toBe(0)
        ->and($refused->json('components.0.effects.html'))->toContain('You have no access to this.')->not->toContain('Counted');

    // A block loaded in a request of its own, for somebody its page refuses: the same, and the request answers.
    app()->setLocale('pt_BR');

    $this->get('/elsewhere')->assertOk()->assertSee('Você não tem acesso a isto.')->assertDontSee('Counted');
});

it('lets a fault of a middleware that is nobody\'s refusal go up, as any fault does', function (): void {
    expect(refusalOf(new WrongPanel(login: false, pages: fn (RouteFactory $route): array => [
        $route->page('/picky', PickyPage::class)->middleware([
            function (Request $request, Closure $next) {
                if ($request->hasHeader('X-Livewire')) {
                    throw new RuntimeException('The guard itself is broken.');
                }

                return $next($request);
            },
        ]),
    ])))->toBe('It was not refused.');

    $picky = blocksOf('/wrong/picky')[0];

    updateBlocks([$picky])->assertStatus(500);
});

it('shows a middleware the route of the page, and a request to its address, on the update of a block', function (): void {
    signInToMixed('ana@example.com');

    $vip = blocksOf('/mixed/vip')[0];
    $members = blocksOf('/mixed/members')[0];

    config()->set('seen', []);

    updateBlocks([$vip, $members])->assertOk();

    expect(config('seen'))->toBe([
        ['mark' => 'panel', 'who' => 'Ana Souza', 'method' => 'GET', 'url' => 'http://localhost/mixed/vip', 'page' => VipPage::class, 'uri' => 'mixed/vip'],
        ['mark' => 'resource', 'who' => 'Ana Souza', 'method' => 'GET', 'url' => 'http://localhost/mixed/vip', 'page' => VipPage::class, 'uri' => 'mixed/vip'],
        ['mark' => 'route', 'who' => 'Ana Souza', 'method' => 'GET', 'url' => 'http://localhost/mixed/vip', 'page' => VipPage::class, 'uri' => 'mixed/vip'],
        ['mark' => 'panel', 'who' => 'Ana Souza', 'method' => 'GET', 'url' => 'http://localhost/mixed/members', 'page' => CustomerListPage::class, 'uri' => 'mixed/members'],
    ]);
});

it('takes the address of the page from what the panel registered, whatever the browser says', function (): void {
    signInToMixed('ana@example.com');

    $vip = blocksOf('/mixed/vip')[0];

    signInToMixed('rui@example.com');
    config()->set('seen', []);

    // The browser says it is on the open page, in every way it can.
    $this->withCredentials()->withCookie(session()->getName(), session()->getId())->postJson(app('livewire')->getUpdateUri().'?page=/mixed/open', [
        'components' => [['snapshot' => $vip, 'updates' => (object) [], 'calls' => []]],
        'url' => 'http://localhost/mixed/open',
        'path' => 'mixed/open',
    ], ['X-Livewire' => '1', 'Referer' => 'http://localhost/mixed/open', 'Origin' => 'http://localhost', 'X-Forwarded-Uri' => '/mixed/open'])
        ->assertOk()
        ->assertJsonPath('components.0.effects.redirect', null)
        ->assertSee('You have no access to this.');

    expect(array_unique(array_column(config('seen'), 'url')))->toBe(['http://localhost/mixed/vip']);
});

it('refuses a state of a block whose page was changed by the browser', function (): void {
    signInToMixed('rui@example.com');

    $members = json_decode(blocksOf('/mixed/members')[0], true);
    $members['data']['pageClass'] = OpenPage::class;

    // The state is signed: a block cannot be moved to a page with a lighter guard.
    updateBlocks([json_encode($members, JSON_THROW_ON_ERROR)])->assertStatus(419);
});

describe('the screens Trama puts in a panel', function (): void {
    it('guards the gallery with the middleware of the panel', function (): void {
        config()->set('app.debug', true);

        expect(refusalOf(new WrongPanel(middleware: [Mark::class.':panel', RequireSession::class])))->toBe('It was not refused.');

        $this->get('/wrong/_trama/gallery')->assertRedirect('/wrong/login?redirectTo=%2Fwrong%2F_trama%2Fgallery');
        $this->get('/wrong/_trama/gallery/table')->assertRedirect('/wrong/login?redirectTo=%2Fwrong%2F_trama%2Fgallery%2Ftable');

        $this->post('/wrong/login?redirectTo=%2Fwrong%2F_trama%2Fgallery%2Ftable', ['email' => 'ana@example.com', 'password' => 'trama-demo'])
            ->assertRedirect('/wrong/_trama/gallery/table');

        config()->set('seen', []);

        $this->get('/wrong/_trama/gallery/table')->assertOk()->assertSee('trama-user-menu-trigger');

        expect(config('seen.0.who'))->toBe('Ana Souza');
    });

    it('leaves the gallery of a panel that says nothing open', function (): void {
        config()->set('app.debug', true);

        expect(refusalOf(new WrongPanel))->toBe('It was not refused.');

        $this->get('/wrong/_trama/gallery/table')->assertOk();
    });

    it('leaves the login and the files of the theme outside the middleware of the panel', function (): void {
        expect(refusalOf(new WrongPanel(middleware: [RequireSession::class])))->toBe('It was not refused.');

        $routes = collect(Route::getRoutes()->getRoutes())->keyBy(fn ($route) => $route->methods()[0].' '.$route->uri());

        foreach (['GET wrong/login', 'POST wrong/login', 'POST wrong/logout', 'GET wrong/_trama/fonts/{index}', 'GET wrong/_trama/logo/{version}'] as $route) {
            expect($routes[$route]->gatherMiddleware())->toBe(['web']);
        }

        $this->get('/wrong/login')->assertOk();
    });
});

describe('a token the API refuses', function (): void {
    it('sends to the login whoever was on a page that requires a session', function (): void {
        signInToMixed('ana@example.com');
        config()->set('refused', app(PanelSessions::class)->opened(session(PanelSessions::key('mixed')))?->token);

        // What was being read is asked for again, and now nobody is signed in.
        $this->get('/mixed/refused-behind-login')->assertRedirect('/mixed/refused-behind-login');

        expect(session(PanelSessions::key('mixed')))->toBeNull();

        $this->get('/mixed/refused-behind-login')->assertRedirect('/mixed/login?redirectTo=%2Fmixed%2Frefused-behind-login');
    });

    it('goes on with nobody signed in on an open page', function (): void {
        signInToMixed('ana@example.com');

        $this->get('/mixed/refused')->assertOk()->assertSee('Read by Ana Souza');

        config()->set('refused', app(PanelSessions::class)->opened(session(PanelSessions::key('mixed')))?->token);

        $this->get('/mixed/refused')->assertRedirect('/mixed/refused');

        expect(session(PanelSessions::key('mixed')))->toBeNull();

        $this->get('/mixed/refused')->assertOk()->assertSee('Read by nobody in particular')->assertDontSee('trama-user-menu-trigger');
    });

    it('goes on with the token another request exchanged, on a page', function (): void {
        signInToMixed('ana@example.com');
        config()->set('refused', app(PanelSessions::class)->opened(session(PanelSessions::key('mixed')))?->token);

        $new = DemoApi::signIn(DemoApi::EVERYTHING);
        $this->get('/mixed/open');
        Cache::put('trama:renewed:'.hash('sha256', session()->getId()).':mixed', app(PanelSessions::class)->sealed($new), 60);

        $this->withCredentials()->withCookie(session()->getName(), session()->getId())->get('/mixed/refused')->assertRedirect('/mixed/refused');

        expect(app(PanelSessions::class)->opened(session(PanelSessions::key('mixed')))?->token)->toBe($new->token);

        $this->get('/mixed/refused')->assertOk()->assertSee('Read by Ana Souza');
    });

    it('lets a block of an open page go on with nobody signed in, when it is mounted and when it is updated', function (): void {
        signInToMixed('ana@example.com');

        $picky = blocksOf('/mixed/picky')[0];

        $this->get('/mixed/picky')->assertSee('Hello, Ana Souza');

        config()->set('refused', app(PanelSessions::class)->opened(session(PanelSessions::key('mixed')))?->token);

        $response = updateBlocks([$picky])->assertOk();

        expect($response->json('components.0.effects.redirect'))->toBeNull()
            ->and($response->json('components.0.effects.html'))->toContain('Hello, whoever you are')
            ->and(session(PanelSessions::key('mixed')))->toBeNull();

        signInToMixed('ana@example.com');
        config()->set('refused', app(PanelSessions::class)->opened(session(PanelSessions::key('mixed')))?->token);

        $this->get('/mixed/picky')->assertOk()->assertSee('Hello, whoever you are');

        expect(session(PanelSessions::key('mixed')))->toBeNull();
    });
});

describe('the welcome page', function (): void {
    it('shows where a panel declares it, to anybody, and says what to do next', function (): void {
        $this->get('/mixed')
            ->assertOk()
            ->assertSee('<title>Welcome - Trama</title>', escape: false)
            ->assertSee('The loom is set.')
            ->assertSee('This panel is running.')
            ->assertSee('register it at "/" in pages() of the panel, in the place of WelcomePage')
            ->assertSee('afterLoginPath() of the authenticator of the panel')
            ->assertSee('https://trama-framework.github.io/docs/"', escape: false)
            ->assertDontSee('trama-user-menu-trigger')
            ->assertDontSee('_trama/gallery')
            ->assertDontSee('MixedPanel')
            ->assertDontSee('Fixtures')
            ->assertDontSee('DemoAuthenticator');
    });

    it('speaks the language of the application', function (): void {
        app()->setLocale('pt_BR');

        $this->get('/mixed')
            ->assertSee('<title>Boas-vindas - Trama</title>', escape: false)
            ->assertSee('O tear está pronto.')
            ->assertSee('Este painel está no ar.')
            ->assertSee('no lugar de WelcomePage')
            ->assertSee('O afterLoginPath() do autenticador do painel')
            ->assertSee('https://trama-framework.github.io/docs/pt-br/"', escape: false);
    });

    it('leads to the gallery when the panel has one, and says nothing of a login to a panel that has none', function (): void {
        config()->set('app.debug', true);

        expect(refusalOf(new WrongPanel(login: false, pages: fn (RouteFactory $route): array => [$route->page('/', WelcomePage::class)])))
            ->toBe('It was not refused.');

        $this->get('/wrong')
            ->assertOk()
            ->assertSee('The loom is set.')
            ->assertSee('href="http://localhost/wrong/_trama/gallery"', escape: false)
            ->assertDontSee('afterLoginPath');
    });

    it('is the same page behind a login, with who is signed in around it', function (): void {
        expect(refusalOf(new WrongPanel(middleware: [RequireSession::class], pages: fn (RouteFactory $route): array => [$route->page('/', WelcomePage::class)])))
            ->toBe('It was not refused.');

        $this->get('/wrong')->assertRedirect('/wrong/login?redirectTo=%2Fwrong');

        $this->post('/wrong/login?redirectTo=%2Fwrong', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect('/wrong');

        $this->get('/wrong')->assertOk()->assertSee('The loom is set.')->assertSee('trama-user-menu-trigger');
    });
});

/*
 * A page can be on several routes of a panel, each with its own middleware.
 * A block is guarded by the route it was drawn on, and by nothing of another
 * route of the same page.
 */
describe('one page on several routes', function (): void {
    beforeEach(function (): void {
        Route::middleware('web')->group(TwinPanel::routes());
    });

    it('guards the block of each route with the middleware of its own route, in one request, whichever comes first', function (bool $keptFirst): void {
        test()->post('/twin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

        $free = blocksOf('/twin/free')[0];
        $kept = blocksOf('/twin/kept')[0];

        expect(json_decode($free, true)['data']['pageRoute'])->toBe('twin/free')
            ->and(json_decode($kept, true)['data']['pageRoute'])->toBe('twin/kept')
            ->and(json_decode($kept, true)['data']['pageClass'])->toBe(json_decode($free, true)['data']['pageClass']);

        // Nobody is signed in any more. The open route still lets its block through, the other one does not.
        test()->withCredentials()->withCookie(session()->getName(), session()->getId())->post('/twin/logout')->assertRedirect();

        $response = updateBlocks($keptFirst ? [$kept, $free] : [$free, $kept])->assertOk();

        [$ofKept, $ofFree] = $keptFirst ? [0, 1] : [1, 0];

        expect($response->json("components.{$ofFree}.effects.html"))->toContain('Hello, whoever you are')
            ->and($response->json("components.{$ofFree}.effects.redirect"))->toBeNull()
            // Sent to the login, to come back to its own route, not to the other one.
            ->and($response->json("components.{$ofKept}.effects.redirect"))->toBe('http://localhost/twin/login?redirectTo=%2Ftwin%2Fkept')
            ->and($response->json("components.{$ofKept}.effects.html"))->toBeNull();
    })->with(['the guarded block first' => true, 'the open block first' => false]);

    it('refuses a state that names the route of the other, and a route the panel did not register for the page', function (): void {
        test()->post('/twin/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

        $kept = blocksOf('/twin/kept')[0];

        // Sent by the browser: the state is locked.
        $this->postJson(app('livewire')->getUpdateUri(), [
            'components' => [['snapshot' => $kept, 'updates' => ['pageRoute' => 'twin/free'], 'calls' => []]],
        ], ['X-Livewire' => '1'])->assertStatus(419);

        // And a block placed by hand with a route that is not one of its page stops with a fault that says so.
        $this->withoutExceptionHandling();

        expect(fn () => app(PageGuard::class)->pass(request(), TwinPanel::class, PickyPage::class, 'twin/login', aRecording(), false))
            ->toThrow(LogicException::class, 'registered no such route for that page');
    });

    it('runs a middleware the application gave a priority in the same position on the page and on the update of its block', function (): void {
        // A project gave one of its guards a priority, ahead of where bindings are replaced. The router moves it up.
        $router = app('router');
        array_splice($router->middlewarePriority, (int) array_search(SubstituteBindings::class, $router->middlewarePriority, true), 0, [WritesItsPlace::class]);

        config()->set('seen', []);
        $block = blocksOf('/twin/sorted')[0];
        $onThePage = array_column(config('seen'), 'mark');

        config()->set('seen', []);
        updateBlocks([$block])->assertOk();
        $onTheBlock = array_column(config('seen'), 'mark');

        // Written third, run first: on the page because of what surrounds the panel, and on the block all the same.
        expect($onThePage)->toBe(['with a priority', 'panel', 'before', 'after'])
            ->and($onTheBlock)->toBe($onThePage);
    });
});
