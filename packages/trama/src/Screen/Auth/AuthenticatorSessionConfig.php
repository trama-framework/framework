<?php

declare(strict_types=1);

namespace Trama\Screen\Auth;

use Trama\ConfigException;

/**
 * The choices about the session a login makes, in the configuration of its
 * authenticator.
 */
final class AuthenticatorSessionConfig
{
    /**
     * @internal It is built by Trama.
     */
    public function __construct(private int $refreshWhenSecondsLeft) {}

    /**
     * The token is exchanged for a new one when it has fewer seconds than this
     * left, while the person uses the panel. The default is 300, or what
     * TRAMA_REFRESH_WHEN_SECONDS_LEFT says.
     */
    public function refreshWhenSecondsLeft(int $seconds): static
    {
        if ($seconds < 0) {
            throw new ConfigException("A token is exchanged with 0 seconds left or more, and it was given {$seconds}.");
        }

        $this->refreshWhenSecondsLeft = $seconds;

        return $this;
    }

    /** How many seconds before its end a token is exchanged. */
    public function resolvedRefreshWhenSecondsLeft(): int
    {
        return $this->refreshWhenSecondsLeft;
    }
}
