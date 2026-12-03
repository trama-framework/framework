<?php

declare(strict_types=1);

namespace Trama\Data\Api;

/**
 * What an API answered to one call: the status, the body and the headers. It
 * is what a contract reads a list, a record or an error from.
 */
final readonly class ApiResponse
{
    /** @var array<string, string> */
    private array $headers;

    /**
     * @param  array<array-key, mixed>  $body  The body, read as JSON. Empty when the body is not JSON.
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public int $status,
        public array $body = [],
        array $headers = [],
    ) {
        $this->headers = array_change_key_case($headers, CASE_LOWER);
    }

    /** The value of a header, whatever the case it is asked in, or null when the answer does not have it. */
    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }
}
