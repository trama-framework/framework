<?php

declare(strict_types=1);

use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Trama\Data\Session;
use Trama\Data\User;
use Trama\Record\Recording;
use Trama\Record\RequestRecord;
use Trama\Screen\Auth\Authenticator;
use Trama\Screen\Auth\PanelSessions;
use Trama\Screen\Debug\DebugPlugin;
use Trama\Tests\Fixtures\Auth\DemoAuthenticator;
use Trama\Tests\Fixtures\Auth\SsoAuthenticator;
use Trama\Tests\Fixtures\Auth\SsoPanel;
use Trama\Tests\Fixtures\Data\DemoApi;
use Trama\Tests\Fixtures\Plugins\WatchedPanel;

/*
 * The calls an authenticator makes, to sign a person in, to exchange a token
 * and to sign out, carry the trace id of the request, are in its record and
 * in the log, and leave there nothing of what was sent: no password, no token.
 */

const PLANTED_PASSWORD = 'planted-password-91c4e2';

beforeEach(function (): void {
    config()->set('app.debug', true);
    config()->set('session.driver', 'array');
    config()->set('cache.default', 'file');
    Cache::flush();

    view()->addNamespace('acme', __DIR__.'/../Fixtures/Plugins/views');

    Route::middleware('web')->group(WatchedPanel::routes());
});

/** @return ArrayObject<int, array{level: string, message: string, context: array<mixed>}> every line written to the log, from now on */
function linesWritten(): ArrayObject
{
    $lines = new ArrayObject;

    Event::listen(function (MessageLogged $logged) use ($lines): void {
        $lines[] = ['level' => $logged->level, 'message' => $logged->message, 'context' => $logged->context];
    });

    return $lines;
}

/** @return ArrayObject<int, ?string> the trace id each call to an API carried, from now on */
function traceIdsSent(): ArrayObject
{
    $sent = new ArrayObject;

    Event::listen(function (RequestSending $sending) use ($sent): void {
        // The trace id of a traceparent, and nothing in X-Trace-Id.
        expect($sending->request->hasHeader('X-Trace-Id'))->toBeFalse();
        preg_match('/^00-([0-9a-f]{32})-[0-9a-f]{16}-01$/', $sending->request->header('traceparent')[0] ?? '', $parts);
        $sent[] = $parts[1] ?? null;
    });

    return $sent;
}

/** What the debug panel draws for a record. */
function drawnByTheDebugPanel(RequestRecord $record): string
{
    $footer = app(DebugPlugin::class)->footer($record);

    expect($footer)->not->toBeNull();

    return view($footer->view, ['data' => $footer->data])->render();
}

/** The record of the last request the test made. */
function recordOfTheLastRequest(): RequestRecord
{
    $recording = Recording::of(app('request'));

    expect($recording)->toBeInstanceOf(Recording::class);

    return $recording->record([]);
}

it('puts a login in the record of its request and in the log, with the trace id, and nothing of the password or the token', function (): void {
    $lines = linesWritten();
    $sent = traceIdsSent();

    $this->post('/watched/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $record = recordOfTheLastRequest();
    $token = app(PanelSessions::class)->of(app('request'), 'watched')?->token;

    expect($token)->toBeString()
        ->and($record->panelClass)->toBe(WatchedPanel::class)
        ->and($record->apiCalls)->toHaveCount(1)
        ->and($record->apiCalls[0]->source)->toBe(DemoAuthenticator::class)
        ->and($record->apiCalls[0]->method)->toBe('POST')
        ->and($record->apiCalls[0]->path)->toBe('/auth/login')
        ->and($record->apiCalls[0]->status)->toBe(200)
        ->and($record->apiCalls[0]->problem)->toBeNull()
        ->and($sent->getArrayCopy())->toBe([$record->traceId])
        ->and(array_column($record->logs, 'event'))->toBe(['api_call'])
        ->and($record->logs[0]->fields)->toMatchArray(['trace_id' => $record->traceId, 'source' => DemoAuthenticator::class, 'path' => '/auth/login', 'status' => 200]);

    // The lines written are the lines kept.
    expect(array_map(static fn (array $line): array => [$line['level'], $line['message'], $line['context']], $lines->getArrayCopy()))
        ->toBe([['info', 'api_call', $record->logs[0]->fields]]);

    foreach (['trama-demo', $token] as $secret) {
        expect(serialize($record))->not->toContain($secret)
            ->and(serialize($lines->getArrayCopy()))->not->toContain($secret);
    }
});

it('takes the password, and anything else that was sent, out of what the API answered to a login it refused', function (): void {
    $lines = linesWritten();

    Http::fake(['*/auth/login' => Http::response([
        'detail' => 'The password '.PLANTED_PASSWORD.' is not the one of ana@example.com.',
    ], 401)]);

    $this->post('/watched/login', ['email' => 'ana@example.com', 'password' => PLANTED_PASSWORD])->assertRedirect();

    $record = recordOfTheLastRequest();

    expect($record->apiCalls[0]->status)->toBe(401)
        ->and($record->apiCalls[0]->problem)->toBe('The password [hidden] is not the one of [hidden].')
        ->and(array_column($record->logs, 'event'))->toBe(['api_call', 'api_error'])
        ->and($record->logs[1]->fields)->toMatchArray(['status' => 401, 'exception' => 'UnauthenticatedException', 'message' => 'The password [hidden] is not the one of [hidden].'])
        ->and(serialize($record))->not->toContain(PLANTED_PASSWORD)
        ->and(serialize($lines->getArrayCopy()))->toContain('api_error')->not->toContain(PLANTED_PASSWORD);
});

it('puts the exchange of a token in the record of the page that made it, and in the log, with no token', function (): void {
    $lines = linesWritten();
    $sent = traceIdsSent();

    Http::fake(['*/auth/refresh' => Http::response([
        'token' => 'new-token-5d1f',
        'expires_at' => Authenticator::now()->modify('+1 hour')->format(DATE_ATOM),
        'user' => ['id' => '1', 'name' => 'Ana Souza', 'email' => 'ana@example.com'],
        'scopes' => ['*'],
    ])]);

    // A token close to its end: the page exchanges it before anything else.
    session()->put(PanelSessions::key('watched'), app(PanelSessions::class)->sealed(
        new Session('old-token-8a2b', Authenticator::now()->modify('+60 seconds'), new User('1', 'Ana Souza', 'ana@example.com'), ['*']),
    ));

    config()->set('footers', []);

    $html = (string) $this->get('/watched/open')->assertOk()->getContent();

    /** @var RequestRecord $record */
    $record = config('footers')[0];

    expect($record->apiCalls)->toHaveCount(1)
        ->and($record->apiCalls[0]->source)->toBe(DemoAuthenticator::class)
        ->and($record->apiCalls[0]->method)->toBe('POST')
        ->and($record->apiCalls[0]->path)->toBe('/auth/refresh')
        ->and($record->apiCalls[0]->status)->toBe(200)
        ->and($sent->getArrayCopy())->toBe([$record->traceId])
        ->and(array_column($record->logs, 'event'))->toBe(['api_call'])
        ->and($html)->toContain('/auth/refresh');

    foreach (['old-token-8a2b', 'new-token-5d1f'] as $token) {
        expect(serialize($record))->not->toContain($token)
            ->and(serialize($lines->getArrayCopy()))->not->toContain($token)
            ->and($html)->not->toContain($token);
    }
});

it('puts the way out in the record of its request and in the log, with no token', function (): void {
    $this->post('/watched/login', ['email' => 'ana@example.com', 'password' => 'trama-demo'])->assertRedirect();

    $token = app(PanelSessions::class)->of(app('request'), 'watched')?->token;
    $lines = linesWritten();
    $sent = traceIdsSent();

    $this->withCredentials()->withCookie(session()->getName(), session()->getId())->post('/watched/logout')->assertRedirect();

    $record = recordOfTheLastRequest();

    expect($token)->toBeString()
        ->and(array_map(static fn ($call): array => [$call->method, $call->path], $record->apiCalls))->toBe([['POST', '/auth/logout']])
        ->and($sent->getArrayCopy())->toBe([$record->traceId])
        ->and($lines->getArrayCopy())->toHaveCount(1)
        ->and(serialize($record))->not->toContain($token)
        ->and(serialize($lines->getArrayCopy()))->not->toContain($token);
});

/*
 * An authenticator of a project that calls the API itself, through api().
 */
describe('a call of a project through api()', function (): void {
    beforeEach(function (): void {
        Route::middleware('web')->group(SsoPanel::routes());
    });

    function cameBackWith(string $code): void
    {
        $location = (string) test()->get('/sso/login/redirect')->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $sent);

        test()->get('/sso/login/callback?'.http_build_query(['code' => $code, 'state' => $sent['state'] ?? '']))->assertRedirect();
    }

    it('carries the traceparent of the request, and is in the record and in an api_call line, with nothing of the token it sent', function (): void {
        $token = DemoApi::signIn('ana@example.com')->token;
        $lines = linesWritten();
        $sent = new ArrayObject;

        Event::listen(function (RequestSending $sending) use ($sent): void {
            $sent[] = $sending->request->header('traceparent')[0] ?? '';
        });

        cameBackWith($token);

        $record = recordOfTheLastRequest();

        expect($sent)->toHaveCount(1)
            ->and($sent[0])->toMatch('/^00-'.$record->traceId.'-(?!0{16})[0-9a-f]{16}-01$/')
            ->and($record->apiCalls)->toHaveCount(1)
            ->and($record->apiCalls[0]->source)->toBe(SsoAuthenticator::class)
            ->and($record->apiCalls[0]->method)->toBe('GET')
            ->and($record->apiCalls[0]->path)->toBe('/auth/me')
            ->and($record->apiCalls[0]->status)->toBe(200)
            ->and($record->apiCalls[0]->spanIds)->toBe([substr($sent[0], 36, 16)])
            ->and(array_column($record->logs, 'event'))->toBe(['api_call'])
            ->and(array_column($lines->getArrayCopy(), 'message'))->toBe(['api_call'])
            ->and(serialize($record))->not->toContain($token)
            ->and(serialize($lines->getArrayCopy()))->not->toContain($token);

        // And the debug panel, drawn from that record, shows the call and not the token.
        expect(drawnByTheDebugPanel($record))->toContain('/auth/me', 'SsoAuthenticator')->not->toContain($token);
    });

    it('writes an api_error line when the API refuses, with nothing of the code it was sent, nor the body', function (): void {
        $lines = linesWritten();
        $code = 'planted-code-3e7a';

        Http::fake(['*/auth/me' => Http::response(['detail' => "The token {$code} is not one of ours."], 401)]);

        cameBackWith($code);

        $record = recordOfTheLastRequest();

        expect(array_column($record->logs, 'event'))->toBe(['api_call', 'api_error'])
            ->and($record->apiCalls[0]->status)->toBe(401)
            ->and($record->apiCalls[0]->problem)->toBe('The token [hidden] is not one of ours.')
            ->and($record->logs[1]->fields)->toMatchArray(['exception' => 'UnauthenticatedException', 'message' => 'The token [hidden] is not one of ours.'])
            ->and(serialize($record))->not->toContain($code)
            ->and(serialize($lines->getArrayCopy()))->not->toContain($code)
            ->and(drawnByTheDebugPanel($record))->toContain('The token [hidden] is not one of ours.')->not->toContain($code);
    });

    it('notes a call that sends a body with nothing of the body, the password included', function (): void {
        $lines = linesWritten();

        Http::fake(['*/auth/login' => Http::response(['detail' => 'No: ana@example.com with trama-demo.'], 403)]);

        // The code "good" signs in with an email and a password, in the body of the call.
        cameBackWith('good');

        $record = recordOfTheLastRequest();

        expect($record->apiCalls[0]->method)->toBe('POST')
            ->and($record->apiCalls[0]->problem)->toBe('No: [hidden] with [hidden].')
            ->and(serialize($record))->not->toContain('trama-demo', 'ana@example.com')
            ->and(serialize($lines->getArrayCopy()))->not->toContain('trama-demo', 'ana@example.com')
            ->and(drawnByTheDebugPanel($record))->not->toContain('trama-demo', 'ana@example.com');
    });

    it('does not follow a redirect the API answers with', function (): void {
        Http::fake([
            '*/auth/me' => Http::response('', 302, ['Location' => 'https://elsewhere.example.com/steal']),
            'https://elsewhere.example.com/*' => Http::response(['token' => 'x']),
        ]);

        cameBackWith('a-code');

        Http::assertSentCount(1);
        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'elsewhere.example.com'));

        expect(recordOfTheLastRequest()->apiCalls[0]->status)->toBe(302);
    });
});
