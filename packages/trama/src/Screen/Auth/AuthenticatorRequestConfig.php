<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use Trama\ConfigCheck;

/**
 * The choices about what goes in a call an authenticator makes to the API of the login,
 * in its configuration.
 */
final class AuthenticatorRequestConfig
{
    private int $timeout = 10;

    /** How many seconds a call to the API of the login waits for an answer before it fails. The default is 10. */
    public function timeout(int $seconds): static
    {
        $this->timeout = ConfigCheck::atLeast($seconds, 1, 'A call to the API of the login waits', 'second');

        return $this;
    }

    /** How many seconds a call to the API of the login waits for an answer. */
    public function resolvedTimeout(): int
    {
        return $this->timeout;
    }
}
