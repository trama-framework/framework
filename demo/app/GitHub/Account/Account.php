<?php

declare(strict_types=1);

namespace App\GitHub\Account;

use DateTimeImmutable;
use Trama\Data\Meta;
use Trama\Data\Model;

/**
 * The account of whoever signed in, with what GitHub counts of it.
 */
final class Account implements Model
{
    /**
     * @param  string  $name  the public name, or the login when there is none
     * @param  DateTimeImmutable  $createdAt  when the account was opened
     */
    public function __construct(
        public readonly string $id,
        public readonly string $login,
        public readonly string $name,
        public readonly string $avatarUrl,
        public readonly int $publicRepositories,
        public readonly int $followers,
        public readonly int $following,
        public readonly DateTimeImmutable $createdAt,
        public readonly Meta $meta,
    ) {}

    /** The month the account was opened: "Mar 2025". */
    public string $since {
        get => $this->createdAt->format('M Y');
    }
}
