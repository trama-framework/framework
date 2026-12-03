<?php

declare(strict_types=1);

namespace Trama\Data;

use DateTimeImmutable;
use SensitiveParameter;

/**
 * Who is signed in, as the API answered it.
 *
 * The scopes are information for a screen to decide what to show. The API is
 * the one that allows or denies.
 */
final readonly class Session
{
    /**
     * @param  ?DateTimeImmutable  $expiresAt  When the token stops working, or null when the API does not say.
     * @param  list<string>  $scopes  Each one written as "resource.action".
     */
    public function __construct(
        #[SensitiveParameter] public string $token,
        public ?DateTimeImmutable $expiresAt,
        public User $user,
        public array $scopes,
    ) {}

    /**
     * Whether the person has a scope. "customers.*" and "*" cover "customers.delete".
     */
    public function hasScope(string $scope): bool
    {
        [$resource] = explode('.', $scope);

        return array_intersect([$scope, "{$resource}.*", '*'], $this->scopes) !== [];
    }
}
