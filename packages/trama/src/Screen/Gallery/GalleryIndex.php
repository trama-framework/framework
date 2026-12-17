<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use ReflectionClass;
use Trama\Data\Names;
use Trama\Screen\Gallery\Stories\ActionStory;
use Trama\Screen\Gallery\Stories\AvatarStory;
use Trama\Screen\Gallery\Stories\BadgeStory;
use Trama\Screen\Gallery\Stories\CheckboxRadioStory;
use Trama\Screen\Gallery\Stories\CodeStory;
use Trama\Screen\Gallery\Stories\ColorSliderStory;
use Trama\Screen\Gallery\Stories\ColourStory;
use Trama\Screen\Gallery\Stories\DisplayStory;
use Trama\Screen\Gallery\Stories\EmptyStateStory;
use Trama\Screen\Gallery\Stories\FailedBlockStory;
use Trama\Screen\Gallery\Stories\FormStory;
use Trama\Screen\Gallery\Stories\GridStory;
use Trama\Screen\Gallery\Stories\IconStory;
use Trama\Screen\Gallery\Stories\ImageStory;
use Trama\Screen\Gallery\Stories\KeyValuesStory;
use Trama\Screen\Gallery\Stories\LinkStory;
use Trama\Screen\Gallery\Stories\LoadingApartStory;
use Trama\Screen\Gallery\Stories\MarkdownFieldStory;
use Trama\Screen\Gallery\Stories\MarkdownStory;
use Trama\Screen\Gallery\Stories\PageOverStory;
use Trama\Screen\Gallery\Stories\PagePiecesStory;
use Trama\Screen\Gallery\Stories\RawCellStory;
use Trama\Screen\Gallery\Stories\RelativeDateStory;
use Trama\Screen\Gallery\Stories\RowAndStackStory;
use Trama\Screen\Gallery\Stories\SelectStory;
use Trama\Screen\Gallery\Stories\TableFiltersStory;
use Trama\Screen\Gallery\Stories\TableStory;
use Trama\Screen\Gallery\Stories\TableTitleStory;
use Trama\Screen\Gallery\Stories\TabsStory;
use Trama\Screen\Gallery\Stories\TextAreaStory;
use Trama\Screen\Gallery\Stories\TextFieldStory;
use Trama\Screen\Gallery\Stories\TextTypeStory;
use Trama\Screen\Gallery\Stories\ToggleButtonsStory;

/**
 * The stories of the gallery, in sections. This is the one place that says
 * which sections exist, in which order, and what is in each. Inside a
 * section the stories are in the alphabetical order of their names.
 *
 * @internal
 */
final readonly class GalleryIndex
{
    /**
     * The sections, in the order of the documentation, each with its stories
     * in the alphabetical order of the name the menu shows: a new story lands
     * in its place. The gallery opens on the first story of the first one.
     *
     * @return array<string, list<class-string<Story>>>
     */
    public function sections(): array
    {
        return array_map(self::byName(...), [
            'Page' => [GridStory::class, LoadingApartStory::class, FailedBlockStory::class, EmptyStateStory::class, PagePiecesStory::class, RowAndStackStory::class, PageOverStory::class, TabsStory::class],
            'Table' => [RawCellStory::class, TableStory::class, TableFiltersStory::class, TableTitleStory::class],
            'Display' => [DisplayStory::class, AvatarStory::class, BadgeStory::class, IconStory::class, ColourStory::class, ImageStory::class, KeyValuesStory::class, CodeStory::class, MarkdownStory::class, RelativeDateStory::class, LinkStory::class],
            'Form' => [ActionStory::class, FormStory::class, TextFieldStory::class, SelectStory::class, TextAreaStory::class, TextTypeStory::class, CheckboxRadioStory::class, ToggleButtonsStory::class, ColorSliderStory::class, MarkdownFieldStory::class],
        ]);
    }

    /**
     * The name the menu shows of a story: its title, which reads nothing of
     * the story, so it is asked of one built with nothing.
     *
     * @param  class-string<Story>  $story
     */
    public function name(string $story): string
    {
        return new ReflectionClass($story)->newInstanceWithoutConstructor()->title();
    }

    /**
     * Stories in the alphabetical order of their names, as a person reads
     * them: capitals and small letters alike.
     *
     * @param  list<class-string<Story>>  $stories
     * @return list<class-string<Story>>
     */
    private function byName(array $stories): array
    {
        usort($stories, fn (string $one, string $other): int => strcasecmp($this->name($one), $this->name($other)));

        return $stories;
    }

    /**
     * The name of a story in an address: TextFieldStory is "text-field".
     *
     * @param  class-string<Story>  $story
     */
    public function slug(string $story): string
    {
        return str_replace(' ', '-', Names::words(Names::shortClass($story, 'Story')));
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
