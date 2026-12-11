<?php

declare(strict_types=1);

namespace App\GitHub;

use Trama\Data\Session;

/**
 * The login on GitHub of whoever is signed in, which the session keeps as
 * its username. The searches and the events of a person are asked by it: a
 * session with none asks nothing of GitHub, and the part says why.
 */
final readonly class GitHubLogin
{
    /**
     * @param  class-string  $source  the source that needs the login, named in the refusal
     *
     * @throws SessionWithoutLogin when the session has no username
     */
    public static function of(?Session $session, string $source): string
    {
        $login = $session === null ? null : $session->user->username;

        return $login === null || $login === '' ? throw SessionWithoutLogin::for($source) : $login;
    }
}
