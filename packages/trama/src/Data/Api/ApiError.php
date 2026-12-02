<?php

declare(strict_types=1);

namespace Trama\Data\Api;

/**
 * An error as an API contract read it: a message written by the API, ready to
 * be shown, and the messages of each field when the data was not valid.
 */
final readonly class ApiError
{
    /**
     * @param  array<string, list<string>>  $fields  The name the API uses for a field => its messages.
     */
    public function __construct(
        public string $message,
        public array $fields = [],
    ) {}
}
