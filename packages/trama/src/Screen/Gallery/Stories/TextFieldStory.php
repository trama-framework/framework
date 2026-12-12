<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Form\AffixPosition;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\AffixStyle;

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
            StoryCase::field('With a hint: an (i) by the label, its text in the tooltip', fn () => $this->field->text('slug')
                ->hint('Lower case letters and dashes: it goes in the address.')),
            StoryCase::field('With a prefix and a suffix', fn () => $this->field->text('price')
                ->affix(AffixPosition::Prefix, fn (AffixStyle $affix) => $affix->text('R$'))
                ->affix(AffixPosition::Suffix, fn (AffixStyle $affix) => $affix->text('/mês'))),
            StoryCase::field('With an icon before the value', fn () => $this->field->text('search')
                ->affix(AffixPosition::Prefix, fn (AffixStyle $affix) => $affix->icon(Icon::MagnifyingGlass))),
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
            'slug' => 'acme-loom',
            'price' => '1.204,00',
            'search' => '',
        ];
    }

    public function errors(): array
    {
        return ['taxId' => 'This tax number is already in use.'];
    }
}
