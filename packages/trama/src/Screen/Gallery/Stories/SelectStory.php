<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;

/**
 * @internal
 */
final class SelectStory extends Story
{
    public function __construct(private FieldFactory $field) {}

    public function title(): string
    {
        return 'Select';
    }

    public function description(): string
    {
        return 'One choice from a fixed list, known when the screen is built. It makes no request.';
    }

    public function cases(): array
    {
        return [
            StoryCase::field('Nothing chosen', fn () => $this->field->select('status')
                ->options(['draft' => 'Draft', 'active' => 'Active', 'archived' => 'Archived'])),
            StoryCase::field('With a value', fn () => $this->field->select('personType')
                ->options(['person' => 'Person', 'company' => 'Company'])
                ->required()),
            StoryCase::field('With an error and its own placeholder', fn () => $this->field->select('country')
                ->options(['br' => 'Brazil', 'pt' => 'Portugal', 'us' => 'United States'])
                ->placeholder('Choose a country')
                ->required()),
            StoryCase::field('Disabled', fn () => $this->field->select('plan')
                ->options(['solo' => 'Solo', 'team' => 'Team', 'company' => 'Company'])
                ->disabled()),
        ];
    }

    public function values(): array
    {
        return [
            'status' => null,
            'personType' => 'company',
            'country' => null,
            'plan' => 'team',
        ];
    }

    public function errors(): array
    {
        return ['country' => 'Choose the country of the customer.'];
    }
}
