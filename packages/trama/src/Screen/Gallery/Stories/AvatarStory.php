<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Shape;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\Table\EmptyStateViewData;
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
        return 'The small picture of a person or an organisation, in a row with its name, at the size of the text, at an address the project gives. With no address, or a picture that does not load, the initials of the text. It is decoration: a screen reader reads the text. Trama keeps no picture and fetches none.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('Each shape, in a row with its name', fn () => [
                $this->display->row([$this->display->avatar(self::PICTURE, 'Acme Loom'), $this->display->text('Acme Loom')->label('Circle, the default')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(self::PICTURE, 'Acme Loom', Shape::Rounded), $this->display->text('Acme Loom')->label('Rounded')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(self::PICTURE, 'Acme Loom', Shape::Square), $this->display->text('Acme Loom')->label('Square')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(self::PICTURE, 'Acme Loom', Shape::None), $this->display->text('Acme Loom')->label('None: as it came')])->gap(Size::Small),
            ]),
            StoryCase::display('No picture: the initials', fn () => [
                $this->display->row([$this->display->avatar(null, 'Ada Lovelace'), $this->display->text('Ada Lovelace')->label('Circle')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(null, 'Acme', Shape::Rounded), $this->display->text('Acme')->label('Rounded')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(null, 'Loom Makers', Shape::Square), $this->display->text('Loom Makers')->label('Square')])->gap(Size::Small),
                $this->display->row([$this->display->avatar(null, 'Acme', Shape::None), $this->display->text('Acme')->label('None: nothing')])->gap(Size::Small),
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
                emptyState: new EmptyStateViewData(title: 'No records found.', description: null),
            ),
        ];
    }

    /**
     * The owner of a repository in a row with its avatar, rounded for an organisation.
     *
     * @param  array{owner: string, picture: ?string, organisation: bool}  $row
     * @return list<Piece>
     */
    private static function owner(CellFactory $cell, array $row): array
    {
        return [
            $cell->row([$cell->avatar($row['picture'], $row['owner'], $row['organisation'] ? Shape::Rounded : Shape::Circle), $cell->text($row['owner'])])->gap(Size::Small),
        ];
    }
}
