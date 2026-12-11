<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;

/**
 * @internal
 */
final class CodeStory extends Story
{
    public function __construct(private DisplayFactory $display) {}

    public function title(): string
    {
        return 'Code';
    }

    public function description(): string
    {
        return 'A text drawn as it is written, in a monospaced box that keeps its spaces and its lines, such as the body of a request or a payload. It is not coloured by language: what is drawn is the text, escaped as any value, and nothing is added to the weight of a page. A long line, and a long text past a height, scroll inside the box.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('A payload, whose last line is longer than the box and scrolls inside it', fn () => [
                $this->display->code('Payload', "{\n    \"id\": 1042,\n    \"customer\": \"Acme Ltd\",\n    \"lines\": [\n        { \"sku\": \"LOOM-01\", \"quantity\": 2 }\n    ],\n    \"note\": \"A long line that goes on past the width of the box, so that it scrolls inside it and the page keeps its width\"\n}"),
            ]),
            StoryCase::display('Code that is missing keeps its label and a dash', fn () => [
                $this->display->code('Signature', null),
            ]),
            StoryCase::displaySkeleton('In a display that loads: a grey bar under the label', fn (?GalleryCity $city) => [
                $this->display->code('Payload', $city?->name),
            ]),
        ];
    }
}
