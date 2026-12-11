<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * What the view of a text field receives.
 */
final readonly class TextFieldViewData
{
    public function __construct(
        public FieldViewData $field,
        public ?string $placeholder,
        public string $type = 'text',
    ) {}
}
