<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;

/**
 * @internal
 */
final class ColorSliderStory extends Story
{
    public function __construct(private FieldFactory $field) {}

    public function title(): string
    {
        return 'Colour picker and slider';
    }

    public function description(): string
    {
        return 'A colour field: the picker of the browser and the colour written in hexadecimal beside it, which is its value. A slider: a number chosen by sliding between a least and a most, in steps, with the number chosen beside it. Both are the controls of the browser: nothing is added to the weight of a page.';
    }

    public function cases(): array
    {
        return [
            StoryCase::field('A colour, picked', fn () => $this->field->color('brand')->label('Colour of the label')),
            StoryCase::field('A colour, with an error', fn () => $this->field->color('accent')->required()),
            StoryCase::field('A slider from 0 to 100, in steps of 5', fn () => $this->field->slider('discount')->label('Discount (%)')->range(0, 100)->step(5)),
            StoryCase::field('A slider, disabled', fn () => $this->field->slider('level')->range(1, 5)->disabled()),
        ];
    }

    public function values(): array
    {
        return ['brand' => '#d73a4a', 'accent' => 'red', 'discount' => 25, 'level' => 3];
    }

    public function errors(): array
    {
        return ['accent' => 'Write the colour in hexadecimal, such as #0e8a16.'];
    }
}
