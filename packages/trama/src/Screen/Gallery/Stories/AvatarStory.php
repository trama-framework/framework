<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Shape;
use Trama\Screen\Size;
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
        return 'A picture before a text, at its size: of a person or an organisation, at an address the project gives. With no address, or a picture that does not load, the initials of the text. It is decoration: a screen reader reads the text. Trama keeps no picture and fetches none.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('Each shape', fn () => [
                $this->display->value('Circle, the default', 'Acme Loom')->avatar(self::PICTURE),
                $this->display->value('Rounded', 'Acme Loom')->avatar(self::PICTURE, Shape::Rounded),
                $this->display->value('Square', 'Acme Loom')->avatar(self::PICTURE, Shape::Square),
                $this->display->value('None: as it came', 'Acme Loom')->avatar(self::PICTURE, Shape::None),
            ]),
            StoryCase::display('No picture: the initials', fn () => [
                $this->display->value('Circle', 'Ada Lovelace')->avatar(null),
                $this->display->value('Rounded', 'Acme')->avatar(null, Shape::Rounded),
                $this->display->value('Square', 'Loom Makers')->avatar(null, Shape::Square),
                $this->display->value('None: nothing', 'Acme')->avatar(null, Shape::None),
            ]),
            StoryCase::display('A picture that does not load', fn () => [
                $this->display->value('The initials in its place', 'Grace Hopper')->avatar(self::BROKEN),
            ]),
            StoryCase::display('At the size of the text', fn () => [
                $this->display->value('Small', 'Acme Loom')->avatar(self::PICTURE)->size(Size::Small),
                $this->display->value('Medium', 'Acme Loom')->avatar(self::PICTURE),
                $this->display->value('Large', 'Acme Loom')->avatar(self::PICTURE)->size(Size::Large)->weight(Weight::Bold),
                $this->display->value('Extra large', 'Acme Loom')->avatar(null)->size(Size::ExtraLarge),
            ]),
            StoryCase::table(
                'In a column, its shape by row',
                fn () => [
                    $this->column->text('owner')->avatar('picture', fn (array $row): Shape => $row['organisation'] ? Shape::Rounded : Shape::Circle),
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
}
