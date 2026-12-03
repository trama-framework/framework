<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\Session;
use Trama\Screen\Auth\PanelSessions;
use Trama\Tests\Fixtures\Auth\SsoPanel;
use Trama\Tests\Fixtures\Auth\TokenPanel;
use Trama\Tests\Fixtures\Data\DemoApi;

/*
 * The logins that are not an email and a password: one made somewhere else,
 * and one with a token the person already has.
 */

beforeEach(function (): void {
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(SsoPanel::routes());
    Route::middleware('web')->group(TokenPanel::routes());
});

function sessionOf(string $panel): ?Session
{
    return app(PanelSessions::class)->opened(session(PanelSessions::key($panel)));
}

/** Leaves to sign in, and gives the state that went out. */
function leaveToSignIn(): string
{
    $location = (string) test()->get('/sso/login/redirect')->headers->get('Location');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $sent);

    return is_string($sent['state'] ?? null) ? $sent['state'] : '';
}

it('shows one button on the login page, and no form to fill', function (): void {
    $this->get('/sso/login')
        ->assertOk()
        ->assertSee('Continue to sign in')
        ->assertSee('/sso/login/redirect')
        ->assertDontSee('name="password"', false);
});

it('has no address to send a form to', function (): void {
    $this->post('/sso/login', ['email' => 'ana@example.com', 'password' => 'x'])->assertStatus(405);
});

it('sends the person out with a state and the address to come back to', function (): void {
    $response = $this->get('/sso/login/redirect');

    $location = (string) $response->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $sent);

    expect($location)->toStartWith('https://id.example.com/authorize?')
        ->and($sent['state'])->toBeString()->toHaveLength(40)
        ->and($sent['redirect_uri'])->toEndWith('/sso/login/callback');
});

it('signs in the person who comes back with the state that went out', function (): void {
    $state = leaveToSignIn();

    $this->get('/sso/login/callback?code=good&state='.$state)->assertRedirect('/sso');

    expect(sessionOf('sso')?->user->name)->toBe('Ana Souza')
        ->and(sessionOf('sso')?->expiresAt)->toBeNull();

    $this->get('/sso')->assertOk()->assertSee('Ana Souza');
});

it('refuses whoever comes back with another state, or with none', function (string $query): void {
    leaveToSignIn();

    $this->get('/sso/login/callback?code=good'.$query)->assertRedirect('/sso/login');
    $this->get('/sso/login')->assertSee('This sign in could not be confirmed. Try again.');

    expect(sessionOf('sso'))->toBeNull();
})->with([
    'another state' => ['&state='.str_repeat('a', 40)],
    'no state' => [''],
    'a state that is not text' => ['&state[]=a'],
]);

it('refuses a return nobody left for', function (): void {
    $this->get('/sso/login/callback?code=good&state=')->assertRedirect('/sso/login');

    expect(sessionOf('sso'))->toBeNull();
});

it('takes a state for one return only', function (): void {
    $state = leaveToSignIn();

    $this->get('/sso/login/callback?code=bad&state='.$state)->assertRedirect('/sso/login');
    $this->get('/sso/login')->assertSee('The code was refused.');

    $this->get('/sso/login/callback?code=good&state='.$state)->assertRedirect('/sso/login');

    expect(sessionOf('sso'))->toBeNull();
});

it('keeps a session with no end known, and never tries to exchange its token', function (): void {
    $this->get('/sso/login/callback?code=good&state='.leaveToSignIn());

    Http::fake();

    $this->travel(30)->days();
    $this->get('/sso')->assertOk();

    Http::assertNothingSent();
});

it('signs out a login that has nothing to tell the other side', function (): void {
    $this->get('/sso/login/callback?code=good&state='.leaveToSignIn());

    $this->post('/sso/logout')->assertRedirect('/sso/login');

    expect(sessionOf('sso'))->toBeNull();
});

it('signs in with one field, when the login page of a project asks for one', function (): void {
    $token = DemoApi::signIn(DemoApi::EVERYTHING)->token;

    $this->post('/token/login', ['token' => $token])->assertRedirect('/token');

    expect(sessionOf('token')?->token)->toBe($token);
});

it('asks for the field of the project, and not for an email and a password', function (): void {
    Http::fake();

    $this->post('/token/login', ['email' => 'ana@example.com', 'password' => 'x'])->assertRedirect('/token/login');
    $this->get('/token/login')->assertSee('Fill in every field.');

    Http::assertNothingSent();
});
