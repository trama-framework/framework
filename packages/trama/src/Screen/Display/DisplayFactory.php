<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

/**
 * Builds the values of a display.
 */
final readonly class DisplayFactory
{
    /**
     * A value: its label, and its text already written. A text that is null
     * or empty is missing: the label stays, and a short dash takes its place.
     */
    public function value(string $label, ?string $text): DisplayValue
    {
        return new DisplayValue($label, $text);
    }
}
