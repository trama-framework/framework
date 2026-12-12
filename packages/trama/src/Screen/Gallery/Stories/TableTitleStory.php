<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Gallery\GalleryCityTable;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Screen;

/**
 * @internal
 */
final class TableTitleStory extends Story
{
    public function __construct(private BlockFactory $block) {}

    public function title(): string
    {
        return 'Table title';
    }

    public function description(): string
    {
        return 'A title of a table, in the head of its own frame, above its filters and its rows, written by the page that places it: no section around the table is needed for a title. The table class stays the same wherever it is placed.';
    }

    public function cases(): array
    {
        return [
            StoryCase::layout('A table with a title of its own', fn () => $this->block->table(GalleryCityTable::class)->title('Cities')),
            StoryCase::layout('Tables with titles, side by side', fn () => $this->block->grid([
                $this->block->table(GalleryCityTable::class)->title('Cities'),
                $this->block->table(GalleryCityTable::class)->title('Where Acme has a loom'),
            ])->columns(2, from: Screen::Medium)),
            StoryCase::layout('A table with no title, as before', fn () => $this->block->table(GalleryCityTable::class)),
        ];
    }
}
