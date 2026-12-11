<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;

/**
 * @internal
 */
final class CheckboxRadioStory extends Story
{
    public function __construct(private FieldFactory $field) {}

    public function title(): string
    {
        return 'Checkbox and radio';
    }

    public function description(): string
    {
        return 'A checkbox is a yes or no, with its label beside the box; its value is true or false. A radio is one choice of a short list, every option in sight, a round button each; its value is the value of the option chosen. A longer list is a select.';
    }

    public function cases(): array
    {
        return [
            StoryCase::field('A checkbox, ticked', fn () => $this->field->checkbox('newsletter')->label('Send me the monthly letter')),
            StoryCase::field('A checkbox, required, with an error', fn () => $this->field->checkbox('terms')->label('I accept the terms of Acme')->required()),
            StoryCase::field('A radio, with an option chosen', fn () => $this->field->radio('plan')->options(['free' => 'Free', 'team' => 'Team', 'enterprise' => 'Enterprise'])),
            StoryCase::field('A radio, disabled', fn () => $this->field->radio('billing')->options(['monthly' => 'Every month', 'yearly' => 'Every year'])->disabled()),
        ];
    }

    public function values(): array
    {
        return ['newsletter' => true, 'terms' => false, 'plan' => 'team', 'billing' => 'yearly'];
    }

    public function errors(): array
    {
        return ['terms' => 'Accept the terms to go on.'];
    }
}
