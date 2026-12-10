<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\TramaApiContract;

/** An API whose "name" must not be read by whoever looks at what was sent. */
final class HiddenNameContract extends TramaApiContract
{
    public function config(ApiConfig $config): ApiConfig
    {
        $config->request->url->hideKeys('name');

        return $config;
    }
}
