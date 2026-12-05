<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * One call to an API, with its repetitions counted in.
 */
final readonly class ApiCall
{
    /**
     * @param  string  $source  the class of the source that made the call
     * @param  string  $method  the HTTP method
     * @param  string  $path  the path that was asked for, without its query
     * @param  int  $status  the status of the last answer, or 0 when the API did not answer
     * @param  float  $durationMs  how long it took, every try and every wait counted
     * @param  int  $tries  how many times it was tried: 1 when it was not repeated
     * @param  ?string  $problem  the message the API answered when it refused, or null when it did not refuse
     * @param  list<string>  $spanIds  the span id each try carried in its traceparent, in order: what ties the call to the logs of the API
     */
    public function __construct(
        public string $source,
        public string $method,
        public string $path,
        public int $status,
        public float $durationMs,
        public int $tries,
        public ?string $problem,
        public array $spanIds = [],
    ) {}
}
