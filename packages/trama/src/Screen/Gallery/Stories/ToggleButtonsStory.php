<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;

/**
 * @internal
 */
final class ToggleButtonsStory extends Story
{
    public function __construct(private FieldFactory $field) {}

    public function title(): string
    {
        return 'Toggle buttons';
    }

    public function description(): string
    {
        return 'A radio drawn as buttons side by side, the one chosen pressed: a short choice read at a glance, such as a period or a view. It is the same field, one choice, with the same keys of a keyboard.';
    }

    public function cases(): array
    {
        return [
            StoryCase::field('A period, with one chosen', fn () => $this->field->radio('period')->options(['day' => 'Day', 'week' => 'Week', 'month' => 'Month', 'year' => 'Year'])->buttons()),
            StoryCase::field('Two options, with an error', fn () => $this->field->radio('view')->options(['list' => 'List', 'board' => 'Board'])->buttons()->required()),
        ];
    }

    public function values(): array
    {
        return ['period' => 'month', 'view' => ''];
    }

    public function errors(): array
    {
        return ['view' => 'Choose how the work is shown.'];
    }
}
