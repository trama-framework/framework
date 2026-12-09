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
     * @param  bool  $searchable  whether the list has a text that narrows it
     * @param  ?string  $note  a line under the control about its list, or null for none
     */
    public function __construct(
        public FieldViewData $field,
        public array $options,
        public ?string $selectedLabel,
        public string $placeholder,
        public string $clearLabel,
        public string $noOptionsMessage,
        public bool $searchable = false,
        public string $searchPrompt = '',
        public string $noSearchResultsMessage = '',
        public ?string $note = null,
    ) {}
}
