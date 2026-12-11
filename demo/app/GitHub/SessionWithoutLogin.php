<?php

declare(strict_types=1);

namespace App\GitHub;

use RuntimeException;

/**
 * The session has no username, the login of the account on GitHub, which the
 * searches and the events of a person are asked by. A session kept before
 * the login was kept has none: nothing is asked of GitHub without it.
 */
final class SessionWithoutLogin extends RuntimeException
{
    public static function for(string $source): self
    {
        return new self("{$source} needs the login of the account on GitHub, and the session has no username: it was kept before the login was. Nothing was asked of GitHub. Sign out and sign in again.");
    }
}
