<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Weight;

/**
 * @internal
 */
final class LoadingApartStory extends Story
{
    public function __construct(
        private ColumnFactory $column,
        private DisplayFactory $display,
        private BlockFactory $block,
    ) {}

    public function title(): string
    {
        return 'Loading apart';
    }

    public function description(): string
    {
        return 'What a block shows until it loads, in a request of its own, when it enters the visible area: its skeleton, in the shape it will have. A block written with ->withPage() comes ready with its page instead. What does not depend on the records is already there, and nothing moves when they arrive.';
    }

    public function cases(): array
    {
        return [
            StoryCase::tableSkeleton('A table: its header, and a grey row for each record of a page', fn () => [
                $this->column->text('name')->sortable(),
                $this->column->text('email'),
                $this->column->text('billingAddress.city')->sortable(),
            ], 5),
            StoryCase::displaySkeleton('A display: its labels, and a grey bar the size of each value', fn (?GalleryCity $city) => [
                $this->display->text($city?->name)->size(Size::Large)->weight(Weight::Bold)->label('City'),
                $this->display->text($city?->id)->size(Size::Small)->label('Id'),
            ]),
            StoryCase::displaySkeleton('A display with sections: its cards and their titles, laid out as they will be', fn (?GalleryCity $city) => [
                $this->block->grid([
                    $this->block->section([
                        $this->display->text($city?->name)->size(Size::Large)->weight(Weight::Bold)->label('Name'),
                    ])->title('City'),
                    $this->block->section([
                        $this->display->text($city?->id)->size(Size::Small)->label('Id'),
                    ])->title('Record'),
                ])->columns(2, from: Screen::Medium),
            ]),
        ];
    }
}
