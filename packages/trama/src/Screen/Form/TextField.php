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

    private TextType $type = TextType::Text;

    /**
     * The kind of text the field takes: an email, a password, a number, a
     * telephone, an address. The browser offers the keyboard of that kind on
     * a phone, and checks what is typed; a password is not shown. The value
     * is the text typed. The default is TextType::Text.
     */
    public function type(TextType $type): static
    {
        return clone ($this, ['type' => $type]);
    }

    /** The text shown inside the field while it is empty. */
    public function placeholder(string $placeholder): static
    {
        return clone ($this, ['placeholder' => $placeholder]);
    }

    /**
     * A prefix and a suffix stand inside the box of the field.
     *
     * @internal
     */
    public function drawsAffixes(): bool
    {
        return true;
    }

    public function view(): string
    {
        return 'trama::fields.text';
    }

    public function viewData(FieldViewData $field): TextFieldViewData
    {
        return new TextFieldViewData(field: $field, placeholder: $this->placeholder, type: match ($this->type) {
            TextType::Text => 'text',
            TextType::Email => 'email',
            TextType::Password => 'password',
            TextType::Number => 'number',
            TextType::Telephone => 'tel',
            TextType::Url => 'url',
        });
    }
}
