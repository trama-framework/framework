<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Screen;

/**
 * @internal
 */
final class KeyValuesStory extends Story
{
    public function __construct(
        private DisplayFactory $display,
    ) {}

    public function title(): string
    {
        return 'Keys and values';
    }

    public function description(): string
    {
        return 'A map of the record, such as its headers or its metadata, drawn under its label as two columns: a key and its value in each line, in the order of the map. A long map shows its first lines and says how many more it has. A map that is null or empty is missing.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('A map, a long one cut after three lines, and an empty one', fn () => [
                $this->display->section([
                    $this->display->keyValues(['Content-Type' => 'application/json', 'Cache-Control' => 'no-store', 'X-Request-Id' => '4bf92f3577b34da6', 'Retry-After' => null])->label('Headers'),
                    $this->display->keyValues(['plan' => 'team', 'seats' => 12, 'trial' => false, 'region' => 'eu-west', 'owner' => 'acme-ana', 'created' => '2026-12-01'], shown: 3)->label('Metadata'),
                    $this->display->keyValues([])->label('Labels'),
                ])->columns(3, from: Screen::Medium),
            ]),
            StoryCase::displaySkeleton('In a display that loads: a grey bar under the label', fn (?GalleryCity $city) => [
                $this->display->keyValues($city === null ? null : ['City' => $city->name])->label('Headers'),
            ]),
        ];
    }
}
