<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use Override;
use Trama\Data\Session;

/**
 * A login where the person leaves the panel, signs in somewhere else and
 * comes back: OAuth, or the single sign-on of a company.
 *
 * The panel makes the state, a random text that goes out and has to come back
 * the same, and checks it before loginFromCallback() is called. An
 * authenticator only sends it on.
 */
abstract class RedirectAuthenticator extends Authenticator
{
    /**
     * The address the person is sent to, to sign in.
     *
     * @param  string  $state  To be sent on as it is. The other side gives it back in "state".
     * @param  string  $callbackUrl  The address of the panel the other side sends the person back to.
     */
    abstract public function redirectTo(string $state, string $callbackUrl): string;

    /**
     * Signs in the person who came back. A failure throws an ApiException,
     * and its message is shown on the login page.
     */
    abstract public function loginFromCallback(CallbackData $callback): Session;

    /** The view of the login page. It receives a LoginViewData, and has one button, which goes to the address in it. */
    #[Override]
    public function loginView(): string
    {
        return 'trama::auth.login-redirect';
    }
}
