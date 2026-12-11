<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\GalleryPictures;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Size;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;

/**
 * @internal
 */
final class ImageStory extends Story
{
    public function __construct(
        private DisplayFactory $display,
        private ColumnFactory $column,
    ) {}

    public function title(): string
    {
        return 'Image';
    }

    public function description(): string
    {
        return 'A picture in the place of the text of a value or of a cell: a logo, a photo, a preview, at a height of the scale of the panel, never wider than its room. The text is its alternative: a screen reader reads it, and it is seen where the picture does not load. With no address, the text is drawn. The small round picture of a person, before the text, is the avatar.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('In a display, at each height; no address draws the text, and a missing value keeps its dash', fn () => [
                $this->display->value('Small', 'Acme')->image(GalleryPictures::LOGO, Size::Small),
                $this->display->value('Medium, the default', 'Acme')->image(GalleryPictures::LOGO),
                $this->display->value('Large', 'Acme')->image(GalleryPictures::LOGO, Size::Large),
                $this->display->value('No address', 'Acme Loom')->image(null),
                $this->display->value('Missing', null)->image(GalleryPictures::LOGO),
            ]),
            StoryCase::displaySkeleton('In a display that loads: a grey bar stands for the picture', fn (?GalleryCity $city) => [
                $this->display->value('Logo', $city?->name)->image(GalleryPictures::LOGO),
            ]),
            StoryCase::table(
                'In a column: the picture of each row from a property of the row; a row with none draws its text',
                fn () => [
                    $this->column->text('name'),
                    $this->column->text('brand')->image('logo'),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Loom of the north workshop', 'brand' => 'Acme', 'logo' => GalleryPictures::LOGO],
                    ['id' => 2, 'name' => 'Spare shuttle', 'brand' => 'Acme', 'logo' => null],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
        ];
    }
}
