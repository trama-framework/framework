<?php

declare(strict_types=1);

namespace Trama\Screen\Theme;

use InvalidArgumentException;

/**
 * The eleven shades of one colour, from the lightest to the darkest.
 *
 * A scale is always whole. The framework does not generate shades.
 */
final readonly class ColorScale
{
    public function __construct(
        public string $shade50,
        public string $shade100,
        public string $shade200,
        public string $shade300,
        public string $shade400,
        public string $shade500,
        public string $shade600,
        public string $shade700,
        public string $shade800,
        public string $shade900,
        public string $shade950,
    ) {
        foreach ($this->shades() as $shade => $color) {
            if (preg_match('/^#[0-9a-fA-F]{6}$/', $color) !== 1) {
                throw new InvalidArgumentException(
                    "Shade {$shade} of a colour scale must be a colour like #C8F03C, [{$color}] given."
                );
            }
        }
    }

    /**
     * The eleven shades of the scale, from 50 to 950, each one a colour like #C8F03C.
     *
     * @return array<int, string>
     */
    public function shades(): array
    {
        return [
            50 => $this->shade50,
            100 => $this->shade100,
            200 => $this->shade200,
            300 => $this->shade300,
            400 => $this->shade400,
            500 => $this->shade500,
            600 => $this->shade600,
            700 => $this->shade700,
            800 => $this->shade800,
            900 => $this->shade900,
            950 => $this->shade950,
        ];
    }
}
