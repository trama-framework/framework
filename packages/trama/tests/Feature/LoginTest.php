<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as SentRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Trama\Data\Api\ApiException;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Screen\Auth\Authenticator;
use Trama\Screen\Auth\Credentials;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Auth\RequireSession;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Resource\RouteFactory;
use Trama\Tests\Fixtures\Auth\ClosedPanel;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Auth\OtherFormatAuthenticator;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\Pages\EmptyPage;
use Trama\Tests\Fixtures\PlainPanel;

/*
 * The login of a panel, against the demo API that runs next to the tests.
 */

const PASSWORD = 'trama-demo';

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    Route::middleware('web')->group(ClosedPanel::routes());
    Route::middleware('web')->group(PlainPanel::routes());
});

function signIn(string $email = DemoApi::EVERYTHING): TestResponse
{
    return test()->post('/closed/login', ['email' => $email, 'password' => PASSWORD]);
}

function keptSession(string $panel = 'closed'): ?Session
{
    return app(PanelSessions::class)->opened(session(PanelSessions::key($panel)));
}

it('sends whoever is not signed in to the login', function (): void {
    $this->get('/closed')->assertRedirect('/closed/login?redirectTo=%2Fclosed');
});

it('leaves a panel without a login open, and gives it no login page', function (): void {
    $this->get('/admin/_trama/gallery/text-field')->assertOk();
    $this->get('/admin/login')->assertNotFound();
    $this->post('/admin/logout')->assertNotFound();
});

it('shows the login page in the look of the panel, as plain HTML', function (): void {
    $this->get('/closed/login')
        ->assertOk()
        ->assertSee('Sign in')
        ->assertSee('to Loom')
        ->assertSee('name="email"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('name="_token"', false)
        ->assertDontSee('support.js', false)
        ->assertDontSee('trama.js', false);
});

it('signs a person in and shows who they are', function (): void {
    signIn()->assertRedirect('/closed');

    $session = keptSession();

    expect($session?->user)->toEqual(new User('1', 'Ana Souza', 'ana@example.com'))
        ->and($session?->scopes)->toBe(['*'])
        ->and($session?->token)->toMatch('/^[a-f0-9]{64}$/');

    $this->get('/closed')
        ->assertOk()
        ->assertSee('Ana Souza')
        ->assertSee('ana@example.com')
        ->assertSee('AS')
        ->assertSee('Sign out');
});

it('never keeps the token as it is', function (): void {
    signIn();

    $kept = session(PanelSessions::key('closed'));

    expect($kept['token'])->not->toBe(keptSession()?->token)
        ->and(json_encode($kept))->not->toContain((string) keptSession()?->token);
});

it('gives the session of the visitor a new id when a person signs in', function (): void {
    $this->get('/closed/login');
    $before = session()->getId();

    signIn();

    expect(session()->getId())->not->toBe($before);
});

it('says what the API said when the password is wrong, and keeps the email', function (): void {
    $this->post('/closed/login', ['email' => 'ana@example.com', 'password' => 'wrong'])
        ->assertRedirect('/closed/login');

    $this->get('/closed/login')
        ->assertSee('The email or the password is not correct.')
        ->assertSee('value="ana@example.com"', false)
        ->assertDontSee('wrong');

    expect(keptSession())->toBeNull();
});

it('asks for both fields without calling the API', function (): void {
    Http::fake();

    $this->post('/closed/login', ['email' => 'ana@example.com', 'password' => ''])->assertRedirect('/closed/login');
    $this->get('/closed/login')->assertSee('Enter your email and your password.');

    Http::assertNothingSent();
});

it('answers a password that is not text the same way for anybody, without calling the API', function (string $email): void {
    Http::fake();

    $this->post('/closed/login', ['email' => $email, 'password' => ['not' => 'text']])->assertRedirect('/closed/login');
    $this->get('/closed/login')->assertSee('Enter your email and your password.');

    Http::assertNothingSent();
})->with([
    'somebody the API knows' => [DemoApi::EVERYTHING],
    'nobody' => ['nobody@example.com'],
]);

it('makes a person wait after five wrong passwords', function (): void {
    foreach (range(1, 5) as $attempt) {
        $this->post('/closed/login', ['email' => 'ana@example.com', 'password' => 'wrong']);
    }

    // The right password does not get through either, until the pause is over.
    signIn();

    $this->get('/closed/login')->assertSee('Too many attempts.');

    expect(keptSession())->toBeNull();
});

it('says so when the API does not answer', function (): void {
    Http::fake(fn () => throw new ConnectionException('down'));

    signIn()->assertRedirect('/closed/login');

    $this->get('/closed/login')->assertSee('The service did not answer.');
});

it('signs a person out of the panel and of the API', function (): void {
    signIn();
    $token = (string) keptSession()?->token;

    $this->post('/closed/logout')->assertRedirect('/closed/login');

    expect(keptSession())->toBeNull()
        ->and(Http::withToken($token)->get(DemoApi::url().'/auth/me')->status())->toBe(401);

    $this->get('/closed')->assertRedirect('/closed/login?redirectTo=%2Fclosed');
});

it('only signs out with a POST, so a link cannot do it', function (): void {
    signIn();

    $this->get('/closed/logout')->assertStatus(405);

    expect(keptSession())->not->toBeNull();
});

it('sends the person to the login when the token is past its end', function (): void {
    signIn();

    $session = keptSession();
    session()->put(PanelSessions::key('closed'), app(PanelSessions::class)->sealed(
        new Session((string) $session?->token, new DateTimeImmutable('-1 minute'), new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
    ));

    $this->get('/closed')->assertRedirect('/closed/login?redirectTo=%2Fclosed');
});

it('exchanges the token when it is close to its end', function (): void {
    signIn();

    $old = keptSession();
    session()->put(PanelSessions::key('closed'), app(PanelSessions::class)->sealed(
        new Session((string) $old?->token, new DateTimeImmutable('+2 minutes'), new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
    ));

    $this->get('/closed')->assertOk();

    $new = keptSession();

    expect($new?->token)->not->toBe($old?->token)
        ->and($new?->expiresAt->getTimestamp())->toBeGreaterThan(time() + 3000)
        ->and(Http::withToken((string) $new?->token)->get(DemoApi::url().'/auth/me')->status())->toBe(200);
});

it('leaves the token alone while it has time left', function (): void {
    signIn();
    $token = keptSession()?->token;

    $this->get('/closed')->assertOk();

    expect(keptSession()?->token)->toBe($token);
});

it('sends the person to the login when the API no longer knows the token', function (): void {
    signIn();

    session()->put(PanelSessions::key('closed'), app(PanelSessions::class)->sealed(
        new Session('a-token-the-api-never-gave', new DateTimeImmutable('+2 minutes'), new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
    ));

    $this->get('/closed')->assertRedirect('/closed/login?redirectTo=%2Fclosed');

    expect(keptSession())->toBeNull();
});

it('does not take a session that was tampered with', function (): void {
    session()->put(PanelSessions::key('closed'), [
        'token' => 'not-encrypted',
        'expires_at' => (new DateTimeImmutable('+1 hour'))->format(DATE_ATOM),
        'user' => ['id' => '1', 'name' => 'Ana Souza', 'email' => 'ana@example.com'],
        'scopes' => ['*'],
    ]);

    $this->get('/closed')->assertRedirect('/closed/login?redirectTo=%2Fclosed');
});

it('refuses a cache that is not shared between requests', function (): void {
    config()->set('cache.default', 'array');

    $this->withoutExceptionHandling();

    expect(fn () => signIn())->toThrow(LogicException::class, 'cannot use the "array" cache store');
});

it('counts an attempt whatever the API answers a wrong password with', function (): void {
    Http::fake(['*' => Http::response(['detail' => 'No.'], 422)]);

    foreach (range(1, 5) as $attempt) {
        $this->post('/closed/login', ['email' => 'ana@example.com', 'password' => 'wrong']);
    }

    $this->post('/closed/login', ['email' => 'ANA@example.com', 'password' => 'wrong']);
    $this->get('/closed/login')->assertSee('Too many attempts.');

    Http::assertSentCount(5);
});

it('makes an address wait after trying a password on many people', function (): void {
    Http::fake(['*' => Http::response(['detail' => 'No.'], 401)]);

    foreach (range(1, 21) as $person) {
        $this->post('/closed/login', ['email' => "person{$person}@example.com", 'password' => 'Spring2026']);
    }

    $this->get('/closed/login')->assertSee('Too many attempts.');

    Http::assertSentCount(20);
});

it('does not follow the API to another address with the token or the password', function (): void {
    Http::fake(['*' => Http::response('', 307, ['Location' => 'https://elsewhere.example/steal'])]);

    signIn()->assertRedirect('/closed/login');

    Http::assertSentCount(1);
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'elsewhere.example'));
});

it('does not let an exchange of token turn a person into another', function (): void {
    signIn();

    $session = keptSession();
    session()->put(PanelSessions::key('closed'), app(PanelSessions::class)->sealed(
        new Session((string) $session?->token, new DateTimeImmutable('+2 minutes'), new User('999', 'Somebody Else', 'else@example.com'), ['*']),
    ));

    $this->get('/closed')->assertRedirect('/closed/login?redirectTo=%2Fclosed');

    expect(keptSession())->toBeNull();
});

it('gives the form a new token when a person signs in', function (): void {
    $this->get('/closed/login');
    $before = csrf_token();

    signIn();

    expect(csrf_token())->not->toBe($before);
});

it('refuses to keep a session in the browser', function (): void {
    config()->set('session.driver', 'cookie');

    $this->withoutExceptionHandling();

    expect(fn () => signIn())->toThrow(LogicException::class, 'cannot use the "cookie" session driver');
});

it('says where the routes of a panel with a login belong', function (): void {
    Route::group([], (new class extends Panel
    {
        public function path(): string
        {
            return '/outside';
        }

        public function authenticator(): string
        {
            return DemoAuthenticator::class;
        }

        public function middleware(): array
        {
            return [RequireSession::class];
        }

        public function pages(RouteFactory $route): array
        {
            return [$route->page('/', EmptyPage::class)];
        }
    })::routes());

    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/outside'))->toThrow(LogicException::class, 'routes/web.php');
});

it('carries the other fields of a login page of a project', function (): void {
    $credentials = new Credentials('ana@example.com', 'secret', ['email' => 'ana@example.com', 'company' => ' acme ', 'remember' => ['x']]);

    expect($credentials->string('company'))->toBe('acme')
        ->and($credentials->string('remember'))->toBe('')
        ->and($credentials->string('nothing'))->toBe('');
});

it('confirms a token and says who the person is', function (): void {
    $authenticator = app(DemoAuthenticator::class);
    $session = $authenticator->login(new Credentials(DemoApi::READ_ONLY, PASSWORD));

    expect($authenticator->current($session->token)->user->name)->toBe('Rui Lima')
        ->and($authenticator->resolvedConfig()->session->resolvedRefreshWhenSecondsLeft())->toBe(300)
        ->and($authenticator)->toBeInstanceOf(Authenticator::class);
});

it('reads the time before the end from the environment', function (): void {
    $_ENV['TRAMA_REFRESH_WHEN_SECONDS_LEFT'] = '600';

    try {
        expect(app(DemoAuthenticator::class)->resolvedConfig()->session->resolvedRefreshWhenSecondsLeft())->toBe(600);
    } finally {
        unset($_ENV['TRAMA_REFRESH_WHEN_SECONDS_LEFT']);
    }
});

it('gives a message, not an error, when the API answers something that is not a session', function (): void {
    Http::fake(['*' => Http::response(['token' => 'abc'])]);

    signIn()->assertRedirect('/closed/login');

    $this->get('/closed/login')->assertSee('Something went wrong on the service.');
});

it('sends the token as a bearer token, and reads the detail of a problem', function (): void {
    Http::fake(['*' => Http::response(['title' => 'Unauthorized', 'detail' => 'Sign in again.'], 401)]);

    expect(fn () => app(DemoAuthenticator::class)->current('abc'))->toThrow(ApiException::class, 'Sign in again.');

    Http::assertSent(fn (SentRequest $request): bool => $request->header('Authorization') === ['Bearer abc']);
});

it('reads the title of a problem that has no detail', function (): void {
    Http::fake(['*' => Http::response(['title' => 'Unauthorized'], 401)]);

    expect(fn () => app(DemoAuthenticator::class)->current('abc'))->toThrow(ApiException::class, 'Unauthorized');
});

it('lets an authenticator carry the token and read an error in the way of its API', function (): void {
    Http::fake(['*' => Http::response(['message' => 'Not you.'], 401)]);

    expect(fn () => app(OtherFormatAuthenticator::class)->current('abc'))->toThrow(ApiException::class, 'Not you.');

    Http::assertSent(fn (SentRequest $request): bool => $request->header('X-Token') === ['abc'] && ! $request->hasHeader('Authorization'));
});
