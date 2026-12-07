<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * One block that ran while a page opened: how long it took and the calls it
 * made to an API.
 */
final readonly class BlockRun
{
    /**
     * @param  string  $block  the block, by the name the record of its updates gives it: a table block is the class of its table
     * @param  float  $durationMs  how long it took to be placed and drawn
     * @param  list<ApiCall>  $apiCalls  the calls it made to an API, in order: the same ones the record of the request lists
     */
    public function __construct(
        public string $block,
        public float $durationMs,
        public array $apiCalls,
    ) {}
}
