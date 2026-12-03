<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use DateTimeImmutable;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use SensitiveParameter;
use Trama\Data\Api\ApiError;
use Trama\Data\Api\ApiException;
use Trama\Data\Environment;
use Trama\Data\Payload;
use Trama\Data\PayloadException;
use Trama\Data\Session;
use Trama\Data\User;

/**
 * The only place that talks to the authentication calls of an API.
 *
 * An authenticator of a project writes path(), the address of those calls.
 * The four operations below work from it. Anything else is changed by
 * overriding a method: there are no hooks. A panel names its authenticator in
 * Panel::authenticator().
 */
abstract class Authenticator
{
    public function __construct(
        protected Environment $environment,
        protected Factory $http,
        private readonly Translator $translator,
    ) {}

    /** The address of the authentication calls, such as "/auth". */
    abstract protected function path(): string;

    /** The address of the API. The default is the one every source uses, TRAMA_API_URL. */
    protected function baseUrl(): string
    {
        return $this->environment->string('TRAMA_API_URL');
    }

    /** How long a call waits for an answer before it fails. */
    protected function timeoutInSeconds(): int
    {
        return 10;
    }

    /**
     * The view of the login page. It receives a LoginViewData, and sends
     * "email" and "password" by POST to the address in it.
     */
    public function loginView(): string
    {
        return 'trama::auth.login';
    }

    /**
     * The token is exchanged for a new one when it has fewer seconds than this
     * left, while the person uses the panel. The default is 300, or what
     * TRAMA_REFRESH_WHEN_SECONDS_LEFT says.
     */
    public function refreshWhenSecondsLeft(): int
    {
        return $this->environment->nullableInt('TRAMA_REFRESH_WHEN_SECONDS_LEFT') ?? 300;
    }

    /** Signs a person in: POST on path() plus "/login", with the email and the password. */
    public function login(Credentials $credentials): Session
    {
        return $this->sessionFrom($this->call('POST', '/login', body: [
            'email' => $credentials->email,
            'password' => $credentials->password,
        ]));
    }

    /** Confirms a token and says who the person is: GET on path() plus "/me". */
    public function current(#[SensitiveParameter] string $token): Session
    {
        return $this->sessionFrom($this->call('GET', '/me', token: $token));
    }

    /** Exchanges the token of a session for a new one: POST on path() plus "/refresh". */
    public function refresh(Session $session): Session
    {
        return $this->sessionFrom($this->call('POST', '/refresh', token: $session->token));
    }

    /** Ends a session: POST on path() plus "/logout". */
    public function logout(Session $session): void
    {
        $this->call('POST', '/logout', token: $session->token);
    }

    /**
     * The session an authentication call answered: "token", "expires_at",
     * "user" with "id", "name" and "email", and "scopes".
     *
     * @param  array<array-key, mixed>  $body
     */
    protected function sessionFrom(array $body): Session
    {
        $payload = new Payload($body);

        try {
            $user = $payload->nested('user');
            $scopes = $body['scopes'] ?? [];

            return new Session(
                token: $payload->string('token'),
                expiresAt: $payload->dateTime('expires_at'),
                user: new User($user->string('id'), $user->string('name'), $user->string('email')),
                scopes: array_values(array_filter(is_array($scopes) ? $scopes : [], is_string(...))),
            );
        } catch (PayloadException) {
            // The API answered something that is not a session. The person gets a message, not a stack trace.
            throw new ApiException(0, new ApiError($this->message('failed')));
        }
    }

    /**
     * One authentication call. A failure throws the ApiException of its
     * status, with the message the API wrote.
     *
     * @param  array<string, mixed>  $body
     * @return array<array-key, mixed>
     */
    protected function call(string $method, string $operation, #[SensitiveParameter] array $body = [], #[SensitiveParameter] ?string $token = null): array
    {
        try {
            $response = $this->http
                ->baseUrl($this->baseUrl())
                ->timeout($this->timeoutInSeconds())
                ->withHeaders($token === null ? [] : $this->headers($token))
                // A redirect would carry the token, or the password, to wherever the answer points.
                ->withoutRedirecting()
                ->acceptJson()
                ->asJson()
                ->send($method, rtrim($this->path(), '/').$operation, $body === [] ? [] : ['json' => $body]);
        } catch (ConnectionException) {
            throw new ApiException(0, new ApiError($this->message('unreachable')));
        }

        $answer = $response->json();
        $answer = is_array($answer) ? $answer : [];

        if ($response->successful()) {
            return $answer;
        }

        throw ApiException::ofStatus(
            $response->status(),
            new ApiError($this->readError($answer) ?? $this->message('failed')),
        );
    }

    /**
     * The headers that carry the token on the calls made with a session.
     *
     * @return array<string, string>
     */
    protected function headers(#[SensitiveParameter] string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }

    /**
     * The message of an error the API answered, or null when it wrote none.
     * A problem of RFC 9457: "detail", and "title" when there is no "detail".
     *
     * @param  array<array-key, mixed>  $body
     */
    protected function readError(array $body): ?string
    {
        foreach (['detail', 'title'] as $member) {
            if (is_string($body[$member] ?? null) && $body[$member] !== '') {
                return $body[$member];
            }
        }

        return null;
    }

    private function message(string $name): string
    {
        $message = $this->translator->get("trama::api.{$name}");

        return is_string($message) ? $message : '';
    }

    /** Now. Apart, so the moment a session is measured against is in one place. */
    final public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable;
    }
}
