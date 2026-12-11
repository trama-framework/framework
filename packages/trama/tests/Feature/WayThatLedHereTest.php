<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Record\RequestRecord;
use Trama\Record\SentElsewhere;
use Trama\Screen\Auth\Authenticator;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Plugin\LedHere;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\Pages\ShopPanel;
use Trama\Tests\Fixtures\Plugins\WatchedPanel;
use Trama\Tests\Fixtures\Plugins\WatchedSsoPanel;

/*
 * Whatever answered a redirect, the record of the request waits for the first
 * page that draws: the login that succeeds or fails, the return of a login
 * made elsewhere, a screen of Trama. The sign-out keeps nothing.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    view()->addNamespace('acme', __DIR__.'/../Fixtures/Plugins/views');

    Route::middleware('web')->group(WatchedPanel::routes());
    Route::middleware('web')->group(WatchedSsoPanel::routes());
    Route::middleware('web')->group(ShopPanel::routes());
});

/** @return list<RequestRecord> */
function recordsShown(): array
{
    $records = config('footers', []);

    config()->set('footers', []);

    return $records;
}

/** Everything the browser and the server hold after a request: the HTML, the session of Laravel, the records. */
function everywhere(string $html): string
{
    return $html.serialize(session()->all()).serialize(config('footers', []));
}

it('shows a login that failed, then the one that succeeded, on the first page after them, with nothing of the passwords', function (): void {
    test()->post('/watched/login', ['email' => 'ana@example.com', 'password' => 'not-her-password-41d'])->assertRedirect('/watched/login');
    test()->get('/watched/login')->assertOk();
    test()->post('/watched/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect('/watched');

    $waiting = serialize(session()->all());
    $html = (string) test()->get('/watched/open')->assertOk()->getContent();
    $ledHere = config('footers')[0]->ledHere;

    expect(array_map(static fn (RequestRecord $record): array => [$record->method, $record->address, $record->end, $record->apiCalls[0]->status], $ledHere))->toEqual([
        ['POST', '/watched/login', new SentElsewhere('/watched/login'), 401],
        ['POST', '/watched/login', new SentElsewhere('/watched'), 200],
    ])
        ->and($html)->toContain('Sent to /watched/login by the login', 'Sent to /watched by the login', '/auth/login', '401')
        ->and($waiting.everywhere($html))->not->toContain('not-her-password-41d', 'trama-demo');
});

it('shows the return of a login made elsewhere, with its call through api(), and nothing of the code or the token', function (): void {
    $token = DemoApi::signIn('ana@example.com')->token;

    $location = (string) test()->get('/watched-sso/login/redirect')->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $sent);

    test()->get('/watched-sso/login/callback?'.http_build_query(['code' => $token, 'state' => $sent['state'] ?? '']))->assertRedirect('/watched-sso');

    $waiting = serialize(session()->all());
    config()->set('footers', []);
    $html = (string) test()->get('/watched-sso')->assertOk()->getContent();
    $ledHere = config('footers')[0]->ledHere;
    $callback = end($ledHere);

    expect($callback->address)->toBe('/watched-sso/login/callback')
        ->and($callback->end)->toEqual(new SentElsewhere('/watched-sso'))
        ->and(array_map(static fn ($call): array => [$call->method, $call->path, $call->status], $callback->apiCalls))->toBe([['GET', '/auth/me', 200]])
        ->and($html)->toContain('Sent to /watched-sso by the return of a login made elsewhere', '/auth/me')
        ->and($waiting.everywhere($html))->not->toContain($token);
});

it('shows the exchange of a token made by a request that ended in a redirect, on the next page, with no token', function (): void {
    Http::fake(['*/auth/refresh' => Http::response([
        'token' => 'new-token-c61e',
        'expires_at' => Authenticator::now()->modify('+1 hour')->format(DATE_ATOM),
        'user' => ['id' => '1', 'name' => 'Ana Souza', 'email' => 'ana@example.com'],
        'scopes' => ['*'],
    ])]);

    session()->put(PanelSessions::key('watched'), app(PanelSessions::class)->sealed(
        new Session('old-token-0b9d', Authenticator::now()->modify('+60 seconds'), new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
    ));

    // The gallery sends the person to its first story: a screen of Trama answered the redirect, after the token was exchanged.
    test()->get('/watched/_trama/gallery')->assertRedirect();

    $waiting = serialize(session()->all());
    config()->set('footers', []);
    $html = (string) test()->get('/watched/open')->assertOk()->getContent();
    $before = config('footers')[0]->ledHere[0];

    expect($before->end)->toEqual(new SentElsewhere('/watched/_trama/gallery/failed-block'))
        ->and(array_map(static fn ($call): array => [$call->method, $call->path], $before->apiCalls))->toBe([['POST', '/auth/refresh']])
        ->and($html)->toContain('Sent to /watched/_trama/gallery/failed-block by the gallery', '/auth/refresh')
        ->and($waiting.everywhere($html))->not->toContain('old-token-0b9d', 'new-token-c61e');
});

it('keeps nothing of a sign-out, and the next person in the same browser sees nothing of the one before', function (): void {
    // Ana is sent to the login, signs in, and something of hers waits.
    test()->get('/watched/members')->assertRedirect();
    test()->post('/watched/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    expect(session()->get(LedHere::key(new WatchedPanel)))->not->toBeEmpty();

    test()->post('/watched/logout')->assertRedirect('/watched/login');

    expect(session()->has(LedHere::key(new WatchedPanel)))->toBeFalse();

    // Rui signs in after her.
    test()->post('/watched/login', ['email' => 'rui@example.com', 'password' => 'trama-demo'])->assertRedirect();

    config()->set('footers', []);
    $html = (string) test()->get('/watched/open')->assertOk()->getContent();
    $ledHere = config('footers')[0]->ledHere;

    expect(array_column($ledHere, 'address'))->toBe(['/watched/login'])
        ->and($ledHere[0]->apiCalls[0]->path)->toBe('/auth/login')
        ->and($html)->not->toContain('/auth/logout', 'ana@example.com', 'Ana ');
});

it('keeps nothing of a login outside debug mode, or in a panel that does not name the debug plugin', function (): void {
    test()->post('/shop/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    expect(session()->has(LedHere::key(new ShopPanel)))->toBeFalse();

    config()->set('app.debug', false);

    test()->post('/watched/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    expect(session()->has(LedHere::key(new WatchedPanel)))->toBeFalse();
});
