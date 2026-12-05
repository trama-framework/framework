<?php

declare(strict_types=1);

namespace App\Plugins;

/**
 * What the view of the support code receives.
 */
final readonly class SupportCodeViewData
{
    public function __construct(
        public string $code,
    ) {}
}
