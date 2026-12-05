<?php

declare(strict_types=1);

namespace Trama\Record;

use DateTimeImmutable;
use Trama\Data\User;

/**
 * Who is signed in, as a summary: the person, the scopes and when the token
 * ends. The token itself is never here.
 */
final readonly class SignedIn
{
    /**
     * @param  list<string>  $scopes  each one written as "resource.action"
     * @param  ?DateTimeImmutable  $expiresAt  when the token stops working, or null when the API does not say
     */
    public function __construct(
        public User $user,
        public array $scopes,
        public ?DateTimeImmutable $expiresAt,
    ) {}
}
