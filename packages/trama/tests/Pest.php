<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;
use Trama\Record\Recording;
use Trama\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Browser', 'Bench');

/** The record of a request, for a test that builds by hand what a request would build. */
function aRecording(): Recording
{
    return new Recording('4bf92f3577b34da6a3ce929d0e0e4736', 'GET', '/somewhere', null, null, null, app(LoggerInterface::class));
}
