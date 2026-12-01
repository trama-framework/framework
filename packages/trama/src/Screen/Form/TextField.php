<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * A field of one line of text.
 *
 * @extends Field<TextFieldViewData>
 */
class TextField extends Field
{
    private ?string $placeholder = null;

    public function placeholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function view(): string
    {
        return 'trama::fields.text';
    }

    public function viewData(FieldViewData $field): TextFieldViewData
    {
        return new TextFieldViewData(field: $field, placeholder: $this->placeholder);
    }
}
