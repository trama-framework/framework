<?php

declare(strict_types=1);

namespace Trama\Data;

/**
 * What an API says about a record besides its data: its version, and what the
 * signed-in person may do with it.
 *
 * It is information for a screen to decide what to show. The API is the one
 * that allows or denies.
 */
final readonly class Meta
{
    /**
     * @param  ?string  $version  Sent back on a write, so the API can tell that the record changed meanwhile.
     * @param  array<string, bool>  $permissions  What the API answered in "can".
     */
    public function __construct(
        public ?string $version = null,
        private array $permissions = [],
    ) {}

    /**
     * The same, with another version: the one the person saw.
     *
     * @internal
     */
    public function withVersion(?string $version): self
    {
        return clone ($this, ['version' => $version]);
    }

    /**
     * Whether the API said the person may do this. What the API did not
     * mention is not allowed.
     */
    public function can(string $operation): bool
    {
        return $this->permissions[$operation] ?? false;
    }
}
