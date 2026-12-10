<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Data\Api\ApiConfig;
use Trama\Data\Api\TramaApiContract;

/** An API whose lists are asked seven records at a time, when whoever asks says no size. */
final class SmallPagesContract extends TramaApiContract
{
    public function config(ApiConfig $config): ApiConfig
    {
        $config->request->pageSize(7);

        return $config;
    }
}
