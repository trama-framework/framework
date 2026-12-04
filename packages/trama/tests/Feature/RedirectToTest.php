<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Tests\Fixtures\Auth\SsoPanel;
use Trama\Tests\Fixtures\Pages\DeskPanel;
use Trama\Tests\Fixtures\Pages\OfficePanel;
use Trama\Tests\Fixtures\Pages\ShopPanel;

/*
 * The address a person was reading goes to the login in the query, as
 * "redirectTo", and comes back from there. It comes from the browser, so it
 * is followed only when it is an address of the same panel. Nothing about it
 * is kept in the session, except while the person is away signing in
 * somewhere else, and then under the state of that one trip.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(ShopPanel::routes());
    Route::middleware('web')->group(DeskPanel::routes());
    Route::middleware('web')->group(SsoPanel::routes());
    Route::middleware('web')->group(OfficePanel::routes());
});

const ANA = ['email' => 'ana@example.com', 'password' => 'trama-demo'];

/** Where the form of a login page is sent, as the page wrote it. */
function actionOf(string $loginPage): string
{
    preg_match('/<form method="POST" action="([^"]+)"/', (string) test()->get($loginPage)->assertOk()->getContent(), $found);

    return html_entity_decode($found[1] ?? '', ENT_QUOTES);
}

/** Leaves to sign in somewhere else, and gives the state that went out. */
function leaveFrom(string $address): string
{
    parse_str((string) parse_url((string) test()->get($address)->headers->get('Location'), PHP_URL_QUERY), $sent);

    return is_string($sent['state'] ?? null) ? $sent['state'] : '';
}

it('sends whoever has no session to the login with the address they asked for, and its query', function (string $asked, string $login): void {
    $this->get($asked)->assertRedirect($login);
})->with([
    'the address of the panel' => ['/office', '/office/login?redirectTo=%2Foffice'],
    'the address of the panel, with a query' => ['/office?from=a-link', '/office/login?redirectTo=%2Foffice%3Ffrom%3Da-link'],
    'a page' => ['/shop/customers', '/shop/login?redirectTo=%2Fshop%2Fcustomers'],
    'a page, with a query' => ['/shop/customers?page=2&order_by=name', '/shop/login?redirectTo=%2Fshop%2Fcustomers%3Fpage%3D2%26order_by%3Dname'],
]);

it('keeps nothing about that address in the session', function (): void {
    $this->get('/shop/customers?page=2');
    $this->get('/shop/login?redirectTo=%2Fshop%2Fcustomers%3Fpage%3D2');
    $this->post('/shop/login?redirectTo=%2Fshop%2Fcustomers%3Fpage%3D2', ['email' => 'ana@example.com', 'password' => 'wrong']);

    $kept = json_encode(Arr::except(session()->all(), ['_token']), JSON_THROW_ON_ERROR);

    expect($kept)->not->toContain('intended', 'redirectTo', 'customers');
});

it('brings the person, after signing in, to the address that came with the login', function (string $asked): void {
    $login = (string) $this->get($asked)->headers->get('Location');
    $action = actionOf($login);

    expect($action)->toEndWith('/login?redirectTo='.rawurlencode($asked));

    $this->post($action, ANA)->assertRedirect($asked);
    $this->get($asked)->assertOk();
})->with(['/shop/customers', '/shop/customers?page=2&order_by=name', '/shop/reports/groups']);

it('goes back to the address of the panel itself, when that was the page asked for', function (): void {
    $this->post(actionOf((string) $this->get('/office')->headers->get('Location')), ANA)->assertRedirect('/office');

    $this->get('/office')->assertOk();
});

it('asks nobody to sign in at an address nothing was declared for', function (): void {
    $this->get('/desk')->assertNotFound();
    $this->get('/desk/nowhere')->assertNotFound();
});

it('ignores an address that is not one of the same panel, and goes where the authenticator says', function (string|array $redirectTo): void {
    $query = '?'.http_build_query(['redirectTo' => $redirectTo]);

    // The page of the login does not pass it on.
    expect(actionOf('/desk/login'.$query))->toBe('http://localhost/desk/login');

    // And whoever sends it anyway is not followed.
    $this->post('/desk/login'.$query, ANA)->assertRedirect('/desk/customers');
})->with([
    'another host' => ['https://elsewhere.example.com/desk/customers'],
    'another host, with no scheme' => ['//elsewhere.example.com/desk/customers'],
    'another host, as some browsers read a backslash' => ['/\\elsewhere.example.com/desk'],
    'two backslashes' => ['\\\\elsewhere.example.com/desk'],
    'a backslash further in' => ['/desk/customers\\..\\..\\elsewhere'],
    'a scheme that runs code' => ['javascript:alert(document.cookie)'],
    'a path with no slash in front' => ['desk/customers'],
    'another panel' => ['/shop/customers'],
    'a name that only starts like the panel' => ['/desktop'],
    'the same, further in' => ['/desk-two/customers'],
    'a way up and out of the panel' => ['/desk/../shop/customers'],
    'the same, encoded' => ['/desk/%2e%2E/shop/customers'],
    'a line break' => ["/desk/customers\r\nSet-Cookie: a=b"],
    'a tab' => ["/desk/\tcustomers"],
    'nothing' => [''],
    'a list instead of a text' => [['/desk/customers']],
    'a list by name' => [['a' => '/desk/customers']],
]);

it('follows an address of the same panel', function (string $redirectTo): void {
    $this->post('/desk/login?'.http_build_query(['redirectTo' => $redirectTo]), ANA)->assertRedirect($redirectTo);
})->with(['/desk', '/desk/', '/desk/customers', '/desk/customers?page=2', '/desk/reports/groups?a=/shop&b=//x#top', '/desk/a.b/..c']);

it('keeps the address for the next try after a wrong password', function (): void {
    $this->post('/shop/login?redirectTo=%2Fshop%2Fcustomers%3Fpage%3D2', ['email' => 'ana@example.com', 'password' => 'wrong'])
        ->assertRedirect('/shop/login?redirectTo=%2Fshop%2Fcustomers%3Fpage%3D2');

    $action = actionOf('/shop/login?redirectTo=%2Fshop%2Fcustomers%3Fpage%3D2');

    $this->post($action, ANA)->assertRedirect('/shop/customers?page=2');
});

it('does not hand the address to the API as if it were a field of the form', function (): void {
    Http::fake(['*' => Http::response(['message' => 'No.'], 401)]);

    $this->post('/shop/login?redirectTo=%2Fshop%2Fcustomers', ANA);

    Http::assertSent(fn (Request $request): bool => ! str_contains($request->body(), 'redirectTo') && ! str_contains($request->url(), 'redirectTo'));
});

describe('a login made somewhere else', function (): void {
    it('writes the address in the link that takes the person there', function (): void {
        $this->get('/sso/login?redirectTo=%2Fsso%3Ftab%3D2')
            ->assertSee('href="http://localhost/sso/login/redirect?redirectTo=%2Fsso%3Ftab%3D2"', escape: false);

        $this->get('/sso/login?redirectTo=//elsewhere.example.com')
            ->assertSee('href="http://localhost/sso/login/redirect"', escape: false);
    });

    it('brings the person who comes back to the address they left for', function (): void {
        $state = leaveFrom('/sso/login/redirect?redirectTo=%2Fsso%3Ftab%3D2');

        $this->get('/sso/login/callback?code=good&state='.$state)->assertRedirect('/sso?tab=2');
    });

    it('never sends the address to the other site', function (): void {
        expect((string) $this->get('/sso/login/redirect?redirectTo=%2Fsso%3Ftab%3D2')->headers->get('Location'))
            ->not->toContain('redirectTo', 'tab');
    });

    it('ignores an address that is not of the panel, on the way out and on the way back', function (string $redirectTo): void {
        $state = leaveFrom('/sso/login/redirect?'.http_build_query(['redirectTo' => $redirectTo]));

        $this->get('/sso/login/callback?code=good&state='.$state)->assertRedirect('http://localhost/sso');
    })->with(['https://elsewhere.example.com/sso', '//elsewhere.example.com', '/\\elsewhere.example.com', '/shop/customers', '/ssomething', '/sso/../shop']);

    it('does not trust what the session kept more than what a query says', function (): void {
        $state = leaveFrom('/sso/login/redirect');

        session()->put('trama.login.state.sso', ['state' => $state, 'redirectTo' => 'https://elsewhere.example.com']);

        $this->get('/sso/login/callback?code=good&state='.$state)->assertRedirect('http://localhost/sso');
    });

    it('keeps the address under the state of one trip, and for that trip only', function (): void {
        $first = leaveFrom('/sso/login/redirect?redirectTo=%2Fsso%3Ftab%3D2');

        // Whoever comes back with another state gets nothing of it, and it is gone.
        $this->get('/sso/login/callback?code=good&state='.str_repeat('a', 40))->assertRedirect('/sso/login');
        $this->get('/sso/login/callback?code=good&state='.$first)->assertRedirect('/sso/login');

        // The next trip starts with nothing.
        $this->get('/sso/login/callback?code=good&state='.leaveFrom('/sso/login/redirect'))->assertRedirect('http://localhost/sso');
    });

    it('keeps the address for the next try when the other side refuses', function (): void {
        $state = leaveFrom('/sso/login/redirect?redirectTo=%2Fsso%3Ftab%3D2');

        $this->get('/sso/login/callback?code=bad&state='.$state)->assertRedirect('/sso/login?redirectTo=%2Fsso%3Ftab%3D2');
    });
});
