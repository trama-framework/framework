<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use DateTimeImmutable;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\Factory;
use Trama\Data\Environment;
use Trama\Data\Session;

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
    public function __construct(
        protected Environment $environment,
        protected Factory $http,
        private readonly Translator $translator,
    ) {}

    /** The view of the login page. It receives a LoginViewData. */
    abstract public function loginView(): string;

    /**
     * The token is exchanged for a new one when it has fewer seconds than this
     * left, while the person uses the panel. The default is 300, or what
     * TRAMA_REFRESH_WHEN_SECONDS_LEFT says.
     */
    public function refreshWhenSecondsLeft(): int
    {
        return $this->environment->nullableInt('TRAMA_REFRESH_WHEN_SECONDS_LEFT') ?? 300;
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

    /** Now. Apart, so the moment a session is measured against is in one place. */
    final public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable;
    }
}
