<?php

declare(strict_types=1);

namespace Trama\Data;

use LogicException;

/**
 * The person who is signed in. An API knows the person by an email, by a
 * username, or by both: one of the two is always there.
 */
final readonly class User
{
    /**
     * @param  string|null  $email  the email of the person, when the API gives one
     * @param  string|null  $username  the name the API knows the person by, a login or a handle, when it gives one
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $email = null,
        public ?string $username = null,
    ) {
        if (($email === null || $email === '') && ($username === null || $username === '')) {
            throw new LogicException("The user [{$id}] has neither an email nor a username. An authenticator gives the email, the username, or both.");
        }
    }
}
