<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Data\Api\TramaApiContract;

/** An API whose "name" must not be read by whoever looks at what was sent. */
final class HiddenNameContract extends TramaApiContract
{
    public function hiddenQueryNames(): array
    {
        return ['name'];
    }
}
