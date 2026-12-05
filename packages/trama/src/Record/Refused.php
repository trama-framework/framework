<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * The answer of a middleware that stopped the request with anything that is
 * not a redirect.
 */
final readonly class Refused extends MiddlewareAnswer
{
    /**
     * @param  int  $status  the HTTP status it answered with
     */
    public function __construct(public int $status) {}
}
