<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * What the view of a slider receives.
 */
final readonly class SliderFieldViewData
{
    public function __construct(
        public FieldViewData $field,
        public int|float $min,
        public int|float $max,
        public int|float $step,
    ) {}
}
