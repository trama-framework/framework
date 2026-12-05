<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * The end of a request that answered with a redirect: the person was sent to
 * another address, and nothing was drawn.
 */
final readonly class SentElsewhere extends RequestEnd
{
    /**
     * @param  string  $to  the path the person was sent to, without its host and its query: a query can carry a code or a token
     */
    public function __construct(public string $to) {}

}
