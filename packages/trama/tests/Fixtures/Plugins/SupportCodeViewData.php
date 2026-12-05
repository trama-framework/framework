<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

/** What the view of the support code receives. */
final readonly class SupportCodeViewData
{
    public function __construct(
        public string $code,
        public ?string $person,
    ) {}
}
