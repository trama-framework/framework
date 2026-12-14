<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Display\DisplayFactory;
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
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/**
 * @internal
 */
final class AvatarStory extends Story
{
    /** A picture the gallery has with it, so that it shows with no network: a drawing of a loom. */
    private const string PICTURE = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 40 40%22%3E%3Crect width=%2240%22 height=%2240%22 fill=%22%234f46e5%22/%3E%3Cpath d=%22M8 8v24M14 8v24M20 8v24M26 8v24M32 8v24%22 stroke=%22%23c7d2fe%22 stroke-width=%222%22/%3E%3Cpath d=%22M4 14h32M4 26h32%22 stroke=%22%23fbbf24%22 stroke-width=%223%22/%3E%3C/svg%3E';

    /** An address that answers that nothing is there: the picture does not load. */
    private const string BROKEN = '/_trama/no-such-avatar.png';

    public function __construct(
        private DisplayFactory $display,
        private ColumnFactory $column,
    ) {}

    public function title(): string
    {
        return 'Avatar';
    }

    public function description(): string
    {
        return 'The picture of a person or an organisation, at an address the project gives, always a square: small, in a row with its name and at the size of the text, or as wide as width() says, written as CSS writes a length. A circle unless shape() says another shape. With no address, or a picture that does not load, the initials of the text, at the size of the avatar. While its picture loads, a grey skeleton in its shape. It is decoration: a screen reader reads the text. Trama keeps no picture and fetches none.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('Each shape, in a row with its name', fn () => [
                $this->display->row([$this->display->avatar(self::PICTURE, 'Acme Loom'), $this->display->text('Acme Loom')->label('Circle, the default')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(self::PICTURE, 'Acme Loom')->shape(Shape::Rounded), $this->display->text('Acme Loom')->label('Rounded')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(self::PICTURE, 'Acme Loom')->shape(Shape::Square), $this->display->text('Acme Loom')->label('Square')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(self::PICTURE, 'Acme Loom')->shape(Shape::None), $this->display->text('Acme Loom')->label('None: as it came')])->gap(Size::Small),
            ]),
            StoryCase::display('No picture: the initials', fn () => [
                $this->display->row([$this->display->avatar(null, 'Ada Lovelace'), $this->display->text('Ada Lovelace')->label('Circle')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(null, 'Acme')->shape(Shape::Rounded), $this->display->text('Acme')->label('Rounded')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(null, 'Loom Makers')->shape(Shape::Square), $this->display->text('Loom Makers')->label('Square')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(null, 'Acme')->shape(Shape::None), $this->display->text('Acme')->label('None: nothing')])->gap(Size::Small),
            ]),
            StoryCase::display('A picture that does not load', fn () => [
                $this->display->row([$this->display->avatar(self::BROKEN, 'Grace Hopper'), $this->display->text('Grace Hopper')->label('The initials in its place')])->gap(Size::Small),
            ]),
            StoryCase::display('At the size of the text', fn () => [
                $this->display->row([$this->display->avatar(self::PICTURE, 'Acme Loom')->size(Size::Small), $this->display->text('Acme Loom')->size(Size::Small)->label('Small')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(self::PICTURE, 'Acme Loom'), $this->display->text('Acme Loom')->label('Medium')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(self::PICTURE, 'Acme Loom')->size(Size::Large), $this->display->text('Acme Loom')->size(Size::Large)->weight(Weight::Bold)->label('Large')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(null, 'Acme Loom')->size(Size::ExtraLarge), $this->display->text('Acme Loom')->size(Size::ExtraLarge)->label('Extra large')])->gap(Size::Small),
            ]),
            StoryCase::display('With a width, as CSS writes a length: a square that wide, and its initials with it', fn () => [
                $this->display->row([
                    $this->display->avatar(self::PICTURE, 'Acme Loom')->width('4rem')->label("width('4rem')"),
                    $this->display->avatar(null, 'Ada Lovelace')->width('4rem')->label('No picture'),
                    $this->display->avatar(self::BROKEN, 'Grace Hopper')->width('4rem')->label('Does not load'),
                    $this->display->avatar(null, 'Acme')->width('4rem')->shape(Shape::Rounded)->label('Rounded'),
                    $this->display->avatar(null, 'Loom Makers')->width('4rem')->shape(Shape::Square)->label('Square'),
                ])->gap(Size::Large)->wrap(),
                $this->display->row([
                    $this->display->avatar(self::PICTURE, 'Acme Loom')->width('8rem')->label("width('8rem')"),
                    $this->display->avatar(null, 'Ada Lovelace')->width('8rem')->label('No picture'),
                ])->gap(Size::Large)->wrap(),
            ]),
            StoryCase::display('By screen: 3rem on a phone, 8rem from a large screen', fn () => [
                $this->display->row([
                    $this->display->avatar(null, 'Ada Lovelace')->width('3rem')->width('8rem', from: Screen::Large),
                    $this->display->text('Ada Lovelace')->size(Size::Large),
                ])->gap(Size::Medium)->verticalAlignment(VerticalAlignment::Center),
            ]),
            StoryCase::displayWaiting('While its picture loads: a skeleton in its shape, with no initials. The gallery keeps these waiting', fn () => [
                $this->display->row([
                    $this->display->avatar(GalleryPictures::NOT_ARRIVED, 'Ada Lovelace')->width('4rem')->label('Circle'),
                    $this->display->avatar(GalleryPictures::NOT_ARRIVED, 'Acme')->width('4rem')->shape(Shape::Rounded)->label('Rounded'),
                    $this->display->avatar(GalleryPictures::NOT_ARRIVED, 'Loom Makers')->width('4rem')->shape(Shape::Square)->label('Square'),
                ])->gap(Size::Large)->wrap(),
                $this->display->row([$this->display->avatar(GalleryPictures::NOT_ARRIVED, 'Ada Lovelace'), $this->display->text('Ada Lovelace')->label('At the size of the text')])->gap(Size::Small),
            ]),
            StoryCase::table(
                'In a raw column, its shape by row',
                fn () => [
                    $this->column->raw('owner', self::owner(...)),
                    $this->column->text('name'),
                ],
                rows: [
                    ['id' => 1, 'owner' => 'acme', 'picture' => self::PICTURE, 'organisation' => true, 'name' => 'loom'],
                    ['id' => 2, 'owner' => 'acme-ana', 'picture' => null, 'organisation' => false, 'name' => 'notes'],
                    ['id' => 3, 'owner' => 'acme-rui', 'picture' => self::BROKEN, 'organisation' => false, 'name' => 'shuttle'],
                ],
            ),
        ];
    }

    /**
     * The owner of a repository in a row with its avatar, rounded for an organisation.
     *
     * @return list<Piece>
     */
    private static function owner(CellFactory $cell, GalleryRow $row): array
    {
        return [
            $cell->row([$cell->avatar($row->text('picture'), $row->text('owner') ?? '')->shape($row->isTrue('organisation') ? Shape::Rounded : Shape::Circle), $cell->text($row->text('owner'))])->gap(Size::Small),
        ];
    }
}
