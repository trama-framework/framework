<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * One line Trama wrote to the log, as it was written.
 */
final readonly class LogLine
{
    /**
     * @param  string  $level  "debug", "info", "warning" or "error"
     * @param  string  $event  what happened
     * @param  array<string, scalar|null>  $fields  the values written with it
     */
    public function __construct(
        public string $level,
        public string $event,
        public array $fields,
    ) {}
}
