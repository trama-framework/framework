<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\GalleryPictures;
use Trama\Screen\Gallery\GalleryRow;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Screen;
use Trama\Screen\Shape;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;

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
        return 'A picture: a logo, a photo, a preview. size() gives it a height of the scale of the panel, never wider than its room; width() and height() give it a measure written as CSS writes a length. One measure keeps its proportion; both fill that box, the picture cut where it does not fit. aspectRatio() gives its proportion: with one measure it is a box too. shape() cuts its corners. While its file loads, its box is a grey skeleton. Its alternative is read by a screen reader, and seen where the picture does not load. With no address, nothing is drawn. The picture of a person, with initials where there is none, is the avatar.';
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
            StoryCase::display('With one measure, as CSS writes a length: the picture keeps its proportion', fn () => [
                $this->display->image(GalleryPictures::LOGO, 'Acme')->width('100%')->label("width('100%'): as wide as what holds it"),
                $this->display->image(GalleryPictures::LOGO, 'Acme')->width('12rem')->label("width('12rem')"),
                $this->display->image(GalleryPictures::LOGO, 'Acme')->height('3rem')->label("height('3rem')"),
                $this->display->image(GalleryPictures::LOGO, 'Acme')->width('calc(50% - 2rem)')->label("width('calc(50% - 2rem)')"),
            ]),
            StoryCase::display('With both measures: the picture fills the box, cut where it does not fit, never stretched', fn () => [
                $this->display->row([
                    $this->display->image(GalleryPictures::LOGO, 'Acme')->width('8rem')->height('8rem')->label('8rem by 8rem'),
                    $this->display->image(GalleryPictures::LOGO, 'Acme')->width('4rem')->height('8rem')->label('4rem by 8rem'),
                ])->gap(Size::Large),
                $this->display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Large)->width('100%')->label('The height of Large and the whole width: the measure wins for its side'),
            ]),
            StoryCase::display('Each shape', fn () => [
                $this->display->row([
                    $this->display->image(GalleryPictures::LOGO, 'Acme')->width('6rem')->height('6rem')->label('None said'),
                    $this->display->image(GalleryPictures::LOGO, 'Acme')->width('6rem')->height('6rem')->shape(Shape::Square)->label('Square'),
                    $this->display->image(GalleryPictures::LOGO, 'Acme')->width('6rem')->height('6rem')->shape(Shape::Rounded)->label('Rounded'),
                    $this->display->image(GalleryPictures::LOGO, 'Acme')->width('6rem')->height('6rem')->shape(Shape::Circle)->label('Circle'),
                ])->gap(Size::Large)->wrap(),
            ]),
            StoryCase::display('By screen: the whole width on a phone, 20rem from a large screen', fn () => [
                $this->display->image(GalleryPictures::LOGO, 'Acme')->width('100%')->width('20rem', from: Screen::Large),
            ]),
            StoryCase::display('With a proportion, as CSS writes aspect-ratio: one measure and a proportion are a box, the picture cut where it does not fit', fn () => [
                $this->display->row([
                    $this->display->image(GalleryPictures::LOGO, 'Acme')->width('16rem')->aspectRatio('16 / 9')->label("width('16rem')->aspectRatio('16 / 9')"),
                    $this->display->image(GalleryPictures::LOGO, 'Acme')->size(Size::Large)->aspectRatio('1')->label("size(Size::Large)->aspectRatio('1')"),
                ])->gap(Size::Large)->wrap(),
            ]),
            StoryCase::displayWaiting('While its file loads: a skeleton, in the box known before the picture arrives. The gallery keeps these waiting', fn () => [
                $this->display->row([
                    $this->display->image(GalleryPictures::NOT_ARRIVED, 'Acme')->width('12rem')->height('6rem')->label('Both measures'),
                    $this->display->image(GalleryPictures::NOT_ARRIVED, 'Acme')->width('12rem')->aspectRatio('16 / 9')->label('A width and a proportion'),
                    $this->display->image(GalleryPictures::NOT_ARRIVED, 'Acme')->size(Size::Large)->label('A size alone: a square until it arrives'),
                    $this->display->image(GalleryPictures::NOT_ARRIVED, 'Acme')->width('6rem')->height('6rem')->shape(Shape::Circle)->label('In its shape'),
                ])->gap(Size::Large)->wrap(),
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
            ),
        ];
    }

    /**
     * The logo of a brand, or its name where it has none.
     *
     * @return list<Piece>
     */
    private static function brand(CellFactory $cell, GalleryRow $row): array
    {
        return [$row->text('logo') === null ? $cell->text($row->text('brand')) : $cell->image($row->text('logo'), $row->text('brand') ?? '')->size(Size::Small)];
    }
}
