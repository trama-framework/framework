<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\GalleryPictures;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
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
        return 'A picture: a logo, a photo, a preview, at a height of the scale of the panel, never wider than its room. Its alternative is read by a screen reader, and seen where the picture does not load. With no address, nothing is drawn. The small round picture of a person is the avatar.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('In a display, at each height; with no address nothing is drawn', fn () => [
                $this->display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small)->label('Small'),
                $this->display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Medium)->label('Medium'),
                $this->display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Large)->label('Large'),
                $this->display->image(null, 'Acme Loom')->label('No address'),
            ]),
            StoryCase::displaySkeleton('In a display that loads: a grey bar stands for the picture', fn (?GalleryCity $city) => [
                $this->display->image(GalleryPictures::LOGO, $city->name ?? 'Acme')->size(Size::Medium)->label('Logo'),
            ]),
            StoryCase::table(
                'In a raw column: the picture of each row, or its text where it has none',
                fn () => [
                    $this->column->text('name'),
                    $this->column->raw('brand', self::brand(...)),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Loom of the north workshop', 'brand' => 'Acme', 'logo' => GalleryPictures::LOGO],
                    ['id' => 2, 'name' => 'Spare shuttle', 'brand' => 'Acme', 'logo' => null],
                ],
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
        ];
    }

    /**
     * The logo of a brand, or its name where it has none.
     *
     * @param  array{brand: string, logo: ?string}  $row
     * @return list<Piece>
     */
    private static function brand(CellFactory $cell, array $row): array
    {
        return [$row['logo'] === null ? $cell->text($row['brand']) : $cell->image($row['logo'], $row['brand'])->size(Size::Small)];
    }
}
