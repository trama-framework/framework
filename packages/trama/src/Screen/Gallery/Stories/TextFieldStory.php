<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;

/**
 * @internal
 */
final class TextFieldStory extends Story
{
    public function __construct(private FieldFactory $field) {}

    public function title(): string
    {
        return 'Text field';
    }

    public function description(): string
    {
        return 'One line of text. Its label is made from its name unless it is given one.';
    }

    public function cases(): array
    {
        return [
            StoryCase::field('Empty, with a label made from the name', fn () => $this->field->text('name')),
            StoryCase::field('With a value', fn () => $this->field->text('email')),
            StoryCase::field('Required, with its own label and a placeholder', fn () => $this->field->text('company')
                ->label('Company name')
                ->placeholder('Acme Ltd')
                ->required()),
            StoryCase::field('With an error', fn () => $this->field->text('taxId')->required()),
            StoryCase::field('Disabled', fn () => $this->field->text('reference')->disabled()),
        ];
    }

    public function values(): array
    {
        return [
            'name' => '',
            'email' => 'ada@example.com',
            'company' => '',
            'taxId' => '12.345',
            'reference' => 'ORD-2026-0042',
        ];
    }

    public function errors(): array
    {
        return ['taxId' => 'This tax number is already in use.'];
    }
}
