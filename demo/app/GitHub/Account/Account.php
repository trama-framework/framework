<?php

declare(strict_types=1);

namespace App\GitHub\Account;

use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * The account of whoever signed in, with what GitHub counts of it.
 */
final readonly class Account implements Model
{
    /**
     * @param  string  $name  the public name, or the login when there is none
     * @param  string  $since  the month the account was opened: "Mar 2025"
     */
    public function __construct(
        public string $id,
        public string $login,
        public string $name,
        public string $avatarUrl,
        public int $publicRepositories,
        public int $followers,
        public int $following,
        public string $since,
        public Meta $meta,
    ) {}
}
