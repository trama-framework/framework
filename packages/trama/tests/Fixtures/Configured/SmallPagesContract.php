<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\TramaApiContract;

/** An API that answers at most seven records in a page. */
final class SmallPagesContract extends TramaApiContract
{
    public function config(ApiConfig $config): ApiConfig
    {
        $config->pagination->largestSize(7);

        return $config;
    }
}
