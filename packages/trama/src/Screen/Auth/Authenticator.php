<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use DateTimeImmutable;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use LogicException;
use Trama\ConfigException;
use Trama\Data\Environment;
use Trama\Data\Session;
use Trama\Record\NotedCall;
use Trama\Record\Recording;

/**
 * What signs people into a panel. A panel names its authenticator in
 * Panel::authenticator().
 *
 * An authenticator of a project extends one of the two classes below this
 * one, which say how the person signs in: FormAuthenticator, on a form of the
 * panel, or RedirectAuthenticator, somewhere else, coming back afterwards.
 * This class has what both share.
 */
abstract class Authenticator
{
    /** The record of the request this authenticator was built for. */
    private ?Recording $recording = null;

    private ?AuthenticatorConfig $resolvedConfig = null;

    public function __construct(
        protected Environment $environment,
        protected Factory $http,
        private readonly Translator $translator,
    ) {}

    /** The view of the login page. It receives a LoginViewData. */
    abstract public function loginView(): string;

    /**
     * The choices of the authenticator: how long a call to the API of the
     * login waits, when a token is exchanged, and which fields of a form have
     * to be filled. It receives them with every default set, and returns them
     * with what differs changed. The default changes nothing.
     */
    public function config(AuthenticatorConfig $config): AuthenticatorConfig
    {
        return $config;
    }

    /**
     * The choices of this authenticator, read once. A choice given a value
     * that makes no sense is refused here, with the authenticator named.
     *
     * @internal Read by Trama.
     */
    final public function resolvedConfig(): AuthenticatorConfig
    {
        if ($this->resolvedConfig !== null) {
            return $this->resolvedConfig;
        }

        try {
            $config = $this->config(new AuthenticatorConfig($this->environment->nullableInt('TRAMA_REFRESH_WHEN_SECONDS_LEFT') ?? 300));
        } catch (ConfigException $refused) {
            throw new LogicException('The authenticator ['.static::class.'] wrote a choice that makes no sense in config(): '.$refused->getMessage(), previous: $refused);
        }

        // A login made somewhere else has no form: what it would say of one would be read by nobody.
        if ($config->form->isWritten() && ! $this instanceof FormAuthenticator) {
            throw new LogicException('The authenticator ['.static::class.'] says which fields of a form are required, and its login is made somewhere else, with no form. Take $config->form->requiredFields() out of its config().');
        }

        return $this->resolvedConfig = $config;
    }

    /**
     * Exchanges the token of a session for a new one. Null says this login has
     * no exchange: the session lasts until its end, and the person signs in again.
     */
    public function refresh(Session $session): ?Session
    {
        return null;
    }

    /**
     * Where the person is sent after signing in: an address under the one of
     * the panel, such as "/customers". The default is the address of the panel
     * itself. An address the person was reading when sent to the login wins
     * over this one.
     */
    public function afterLoginPath(Session $session): string
    {
        return '/';
    }

    /** Ends a session where it was made. The default does nothing: the panel forgets the session either way. */
    public function logout(Session $session): void {}

    /** A text of Trama about a call that failed: "failed" or "unreachable". */
    final protected function message(string $name): string
    {
        $message = $this->translator->get("trama::api.{$name}");

        return is_string($message) ? $message : '';
    }

    /**
     * The record of the request this authenticator works for: the calls it
     * makes are noted there.
     *
     * @internal Called by Trama, which builds an authenticator for each request.
     */
    final public function recordIn(Recording $recording): void
    {
        $this->recording = $recording;
    }

    /**
     * The address of the API of the login. The default is the one every
     * source uses, TRAMA_API_URL.
     */
    protected function baseUrl(): string
    {
        return $this->environment->string('TRAMA_API_URL');
    }

    /**
     * An HTTP client of Laravel aimed at the API of the login, for a call an
     * authenticator makes itself, such as the exchange of a code in
     * loginFromCallback() of a RedirectAuthenticator:
     *
     *     $response = $this->api()->post('/auth/exchange', ['code' => $callback->string('code')]);
     *
     * The address is baseUrl(), the timeout what config() says. The call does
     * not follow redirects, because a redirect would carry a token or a code
     * to wherever the answer points. It carries the trace id of the request,
     * in a traceparent, and it is noted in the record of the request: the log
     * and the debug panel show it with the other calls of Trama. What it
     * sends (the body, a code, a token) is never noted.
     */
    final protected function api(): PendingRequest
    {
        $request = $this->http
            ->baseUrl($this->baseUrl())
            ->timeout($this->resolvedConfig()->request->resolvedTimeout())
            ->withoutRedirecting();

        return $this->recording === null
            ? $request
            : $request->withMiddleware(new NotedCall($this->recording, static::class, $this->message('unreachable')));
    }

    /** Now. Apart, so the moment a session is measured against is in one place. */
    final public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable;
    }
}
