<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Trama\Screen\Gallery\Stories\AvatarStory;
use Trama\Screen\Gallery\Stories\BadgeStory;
use Trama\Screen\Gallery\Stories\CheckboxRadioStory;
use Trama\Screen\Gallery\Stories\CodeStory;
use Trama\Screen\Gallery\Stories\ColorSliderStory;
use Trama\Screen\Gallery\Stories\ColourStory;
use Trama\Screen\Gallery\Stories\DisplayStory;
use Trama\Screen\Gallery\Stories\EmptyStateStory;
use Trama\Screen\Gallery\Stories\FailedBlockStory;
use Trama\Screen\Gallery\Stories\IconStory;
use Trama\Screen\Gallery\Stories\ImageStory;
use Trama\Screen\Gallery\Stories\KeyValuesStory;
use Trama\Screen\Gallery\Stories\LayoutStory;
use Trama\Screen\Gallery\Stories\LoadingApartStory;
use Trama\Screen\Gallery\Stories\PagePiecesStory;
use Trama\Screen\Gallery\Stories\SelectStory;
use Trama\Screen\Gallery\Stories\TableFiltersStory;
use Trama\Screen\Gallery\Stories\TableStory;
use Trama\Screen\Gallery\Stories\TableTitleStory;
use Trama\Screen\Gallery\Stories\TextAreaStory;
use Trama\Screen\Gallery\Stories\TextFieldStory;
use Trama\Screen\Gallery\Stories\TextTypeStory;
use Trama\Screen\Gallery\Stories\ToggleButtonsStory;

/**
 * The stories of the gallery, in sections. This is the one place that says
 * which sections exist, in which order, and what is in each.
 *
 * @internal
 */
final readonly class GalleryIndex
{
    /**
     * @return array<string, list<class-string<Story>>>
     */
    public function sections(): array
    {
        return [
            'Fields' => [TextFieldStory::class, SelectStory::class, TextAreaStory::class, TextTypeStory::class, CheckboxRadioStory::class, ToggleButtonsStory::class, ColorSliderStory::class],
            'Table' => [TableStory::class, TableFiltersStory::class, TableTitleStory::class],
            'Display' => [DisplayStory::class, AvatarStory::class, BadgeStory::class, IconStory::class, ColourStory::class, ImageStory::class, KeyValuesStory::class, CodeStory::class],
            'Page' => [LayoutStory::class, LoadingApartStory::class, FailedBlockStory::class, EmptyStateStory::class, PagePiecesStory::class],
        ];
    }

    /**
     * The name of a story in an address: TextFieldStory is "text-field".
     *
     * @param  class-string<Story>  $story
     */
    public function slug(string $story): string
    {
        $name = (string) preg_replace('/Story$/', '', substr((string) strrchr('\\'.$story, '\\'), 1));

        return strtolower((string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', '-', $name));
    }

    /**
     * @return ?class-string<Story>
     */
    public function find(string $slug): ?string
    {
        foreach ($this->sections() as $stories) {
            foreach ($stories as $story) {
                if ($this->slug($story) === $slug) {
                    return $story;
                }
            }
        }

        return null;
    }

    /**
     * @return ?class-string<Story>
     */
    public function first(): ?string
    {
        foreach ($this->sections() as $stories) {
            foreach ($stories as $story) {
                return $story;
            }
        }

        return null;
    }
}
