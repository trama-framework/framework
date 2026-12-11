<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * What the view of a colour field receives.
 */
final readonly class ColorFieldViewData
{
    public function __construct(public FieldViewData $field) {}
}
