<?php

declare(strict_types=1);

namespace Trama\Data\Api;

/**
 * One record as an API contract read it: its attributes with the names of the
 * API, apart from what the API says about it.
 */
final readonly class ApiRecord
{
    /**
     * @param  array<array-key, mixed>  $attributes
     * @param  array<string, bool>  $can
     */
    public function __construct(
        public array $attributes,
        public ?string $version = null,
        public array $can = [],
    ) {}
}
