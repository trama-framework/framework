<?php

declare(strict_types=1);

namespace Trama\Screen\Theme;

use InvalidArgumentException;

/**
 * The image shown as the logo of a panel.
 *
 * The paths are relative to the root of the application. Without a dark
 * version, the light one is shown in both modes.
 */
final readonly class Logo
{
    public function __construct(
        public string $light,
        public ?string $dark = null,
        public string $height = '1.5rem',
    ) {
        if (preg_match('/^\d+(\.\d+)?(rem|em|px)$/', $height) !== 1) {
            throw new InvalidArgumentException(
                "The height of a logo must be a size like 1.5rem or 24px, [{$height}] given."
            );
        }
    }
}
