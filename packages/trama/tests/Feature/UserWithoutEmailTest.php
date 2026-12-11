<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;
use Trama\Data\Api\ApiException;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Screen\Auth\PanelSessions;
use Trama\Tests\Fixtures\Auth\ClosedPanel;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;

/*
 * A person the API knows by a username and no email, or by an email and no
 * username: the session keeps what there is, and every screen shows it.
 */

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(ClosedPanel::routes());
});

/** The session an authentication call answered with this user, as a form authenticator reads it. */
function sessionAnswered(array $user): Session
{
    $body = ['token' => 'a-token-of-the-test', 'expires_at' => '2026-12-31T10:00:00Z', 'user' => $user, 'scopes' => ['*']];

    return (fn (array $body): Session => $this->sessionFrom($body))->call(app(DemoAuthenticator::class), $body);
}

it('keeps the email and the username of a session, and opens it again with both', function (User $user): void {
    $sessions = app(PanelSessions::class);

    expect($sessions->opened($sessions->sealed(new Session('a-token', null, $user, ['*'])))?->user)->toEqual($user);
})->with([
    'an email alone' => [new User('1', 'Ana Souza', 'ana@example.com')],
    'a username alone' => [new User('2', 'Ana of Acme', username: 'acme-ana')],
    'both' => [new User('3', 'Ana of Acme', 'ana@acme.example', 'acme-ana')],
]);

it('opens a session kept before the username was kept: it has the email and no username', function (): void {
    $kept = ['token' => Crypt::encrypt('a-token'), 'expires_at' => null, 'user' => ['id' => '1', 'name' => 'Ana Souza', 'email' => 'ana@example.com'], 'scopes' => ['*']];

    expect(app(PanelSessions::class)->opened($kept)?->user)->toEqual(new User('1', 'Ana Souza', 'ana@example.com'));
});

it('opens no session kept with neither an email nor a username', function (): void {
    $kept = ['token' => Crypt::encrypt('a-token'), 'expires_at' => null, 'user' => ['id' => '1', 'name' => 'Ana Souza', 'email' => ''], 'scopes' => ['*']];

    expect(app(PanelSessions::class)->opened($kept))->toBeNull();
});

it('reads the user an API answered with an email, a username or both, and refuses one with neither', function (): void {
    expect(sessionAnswered(['id' => '1', 'name' => 'Ana Souza', 'email' => 'ana@example.com'])->user)->toEqual(new User('1', 'Ana Souza', 'ana@example.com'))
        ->and(sessionAnswered(['id' => '2', 'name' => 'Ana of Acme', 'username' => 'acme-ana'])->user)->toEqual(new User('2', 'Ana of Acme', username: 'acme-ana'))
        ->and(sessionAnswered(['id' => '3', 'name' => 'Ana of Acme', 'email' => 'ana@acme.example', 'username' => 'acme-ana'])->user)->toEqual(new User('3', 'Ana of Acme', 'ana@acme.example', 'acme-ana'))
        ->and(fn (): Session => sessionAnswered(['id' => '4', 'name' => 'Nobody']))->toThrow(ApiException::class);
});

it('shows the username under the name in the user menu when the API gave no email, and no empty line', function (): void {
    session()->put(PanelSessions::key('closed'), app(PanelSessions::class)->sealed(new Session('a-token', null, new User('2', 'Ana of Acme', username: 'acme-ana'), ['*'])));

    expect((string) $this->get('/closed')->getContent())->toContain('<span class="trama-user-menu-email">acme-ana</span>');
});
