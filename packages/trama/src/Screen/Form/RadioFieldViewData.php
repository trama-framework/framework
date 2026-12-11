<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * What the view of a radio receives.
 */
final readonly class RadioFieldViewData
{
    /**
     * @param  list<SelectOption>  $options
     */
    public function __construct(
        public FieldViewData $field,
        public array $options,
    ) {}
}
