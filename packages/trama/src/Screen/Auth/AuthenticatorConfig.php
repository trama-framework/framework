<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

/**
 * The choices of an authenticator, each with its default set. An
 * authenticator receives it in config(), changes what it wants different, and
 * returns it. The choices are grouped by what they are about: what goes in a
 * call to the API of the login, the session the login makes, and the form of a login made
 * on the panel.
 */
final class AuthenticatorConfig
{
    /** What goes in a call to the API of the login: how long it waits. */
    public readonly AuthenticatorRequestConfig $request;

    /** When the token of a session is exchanged. */
    public readonly AuthenticatorSessionConfig $session;

    /** What the form of a login made on the panel asks for. */
    public readonly AuthenticatorFormConfig $form;

    /**
     * @internal It is built by Trama, with the defaults of the environment.
     *
     * @param  int  $refreshWhenSecondsLeft  the default of when a token is exchanged: 300, or what TRAMA_REFRESH_WHEN_SECONDS_LEFT says
     */
    public function __construct(int $refreshWhenSecondsLeft = 300)
    {
        $this->request = new AuthenticatorRequestConfig;
        $this->session = new AuthenticatorSessionConfig($refreshWhenSecondsLeft);
        $this->form = new AuthenticatorFormConfig;
    }
}
