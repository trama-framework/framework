<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;

/**
 * @internal
 */
final class KeyValuesStory extends Story
{
    public function __construct(
        private DisplayFactory $display,
        private BlockFactory $block,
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
                $this->block->columns([
                    $this->display->keyValues('Headers', ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store', 'X-Request-Id' => '4bf92f3577b34da6', 'Retry-After' => null]),
                    $this->display->keyValues('Metadata', ['plan' => 'team', 'seats' => 12, 'trial' => false, 'region' => 'eu-west', 'owner' => 'acme-ana', 'created' => '2026-12-01'], shown: 3),
                    $this->display->keyValues('Labels', []),
                ]),
            ]),
            StoryCase::displaySkeleton('In a display that loads: a grey bar under the label', fn (?GalleryCity $city) => [
                $this->display->keyValues('Headers', $city === null ? null : ['City' => $city->name]),
            ]),
        ];
    }
}
