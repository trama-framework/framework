<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\TextType;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;

/**
 * @internal
 */
final class TextTypeStory extends Story
{
    public function __construct(private FieldFactory $field) {}

    public function title(): string
    {
        return 'Text types';
    }

    public function description(): string
    {
        return 'A text field says the kind of text it takes: an email, a password, a number, a telephone, an address. The browser offers the keyboard of that kind on a phone and checks what is typed; a password is not shown. The value is the text typed.';
    }

    public function cases(): array
    {
        return [
            StoryCase::field('An email', fn () => $this->field->text('email')->type(TextType::Email)),
            StoryCase::field('A password: what is typed is not shown', fn () => $this->field->text('password')->type(TextType::Password)),
            StoryCase::field('A number', fn () => $this->field->text('seats')->type(TextType::Number)),
            StoryCase::field('A telephone', fn () => $this->field->text('phone')->type(TextType::Telephone)),
            StoryCase::field('An address of a page, with an error', fn () => $this->field->text('website')->type(TextType::Url)),
        ];
    }

    public function values(): array
    {
        return ['email' => 'ada@example.com', 'password' => 'a secret', 'seats' => '12', 'phone' => '+351 210 000 000', 'website' => 'acme'];
    }

    public function errors(): array
    {
        return ['website' => 'Write the whole address, with https://.'];
    }
}
