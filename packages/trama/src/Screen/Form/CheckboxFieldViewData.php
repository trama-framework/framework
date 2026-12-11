<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * What the view of a checkbox receives.
 */
final readonly class CheckboxFieldViewData
{
    public function __construct(public FieldViewData $field) {}
}
