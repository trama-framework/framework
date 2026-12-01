<?php

declare(strict_types=1);

namespace Trama\Screen\Theme;

/**
 * A font file that a project brings with its theme.
 *
 * The path is relative to the root of the application.
 */
final readonly class FontFile
{
    public function __construct(
        public string $family,
        public int $weight,
        public string $path,
    ) {}
}
