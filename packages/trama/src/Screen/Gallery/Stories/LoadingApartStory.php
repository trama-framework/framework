<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\GalleryPictures;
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
    ) {}

    public function title(): string
    {
        return 'Loading apart';
    }

    public function description(): string
    {
        return 'What a block shows until it loads, in a request of its own, when it enters the visible area: its skeleton, in the shape it will have. A block written with ->withPage() comes ready with its page instead. What does not depend on the records is already there, and nothing moves when they arrive. The file of a picture is a request apart too: an image and an avatar show a skeleton until it arrives.';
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
            StoryCase::displaySkeleton('A display with sections: its boxes, their titles and their columns, laid out as they will be', fn (?GalleryCity $city) => [
                $this->display->section([
                    $this->display->text($city?->name)->size(Size::Large)->weight(Weight::Bold)->span(2, from: Screen::Medium)->label('Name'),
                    $this->display->text($city?->id)->size(Size::Small)->label('Id'),
                ])->columns(3, from: Screen::Medium)->title('City'),
                $this->display->section([
                    $this->display->text($city?->id)->size(Size::Small)->label('In an address'),
                ])->title('Record'),
            ]),
            StoryCase::displayWaiting('A picture: its file is a request apart too. A grey box in its shape until it arrives. The gallery keeps these waiting', fn () => [
                $this->display->row([
                    $this->display->avatar(GalleryPictures::NOT_ARRIVED, 'Ada Lovelace')->width('6rem'),
                    $this->display->image(GalleryPictures::NOT_ARRIVED, 'Acme')->width('16rem')->aspectRatio('16 / 9'),
                ])->gap(Size::Large),
            ]),
        ];
    }
}
