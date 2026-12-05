<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * The answer of a middleware that sent the person to another address.
 */
final readonly class Redirected extends MiddlewareAnswer
{
    /**
     * @param  string  $to  the path the person was sent to, without its host and its query: a query can carry a code or a token
     */
    public function __construct(public string $to) {}
}
