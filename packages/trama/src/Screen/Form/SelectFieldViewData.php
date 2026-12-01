<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * What the view of a select field receives.
 */
final readonly class SelectFieldViewData
{
    /**
     * @param  list<SelectOption>  $options
     * @param  ?string  $selectedLabel  the label of the option the value points to, or null when there is none
     */
    public function __construct(
        public FieldViewData $field,
        public array $options,
        public ?string $selectedLabel,
        public string $placeholder,
        public string $clearLabel,
        public string $noOptionsMessage,
    ) {}
}
