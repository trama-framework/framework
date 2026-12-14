<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryRow;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\Table\CellFactory;
use Trama\Screen\Table\ColumnFactory;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/**
 * @internal
 */
final class RowAndStackStory extends Story
{
    /** A picture the gallery has with it, so that it shows with no network: a drawing of a loom. */
    private const string PICTURE = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 40 40%22%3E%3Crect width=%2240%22 height=%2240%22 fill=%22%234f46e5%22/%3E%3Cpath d=%22M8 8v24M14 8v24M20 8v24M26 8v24M32 8v24%22 stroke=%22%23c7d2fe%22 stroke-width=%222%22/%3E%3Cpath d=%22M4 14h32M4 26h32%22 stroke=%22%23fbbf24%22 stroke-width=%223%22/%3E%3C/svg%3E';

    public function __construct(
        private DisplayFactory $display,
        private ColumnFactory $column,
    ) {}

    public function title(): string
    {
        return 'Row and stack';
    }

    public function description(): string
    {
        return 'row() puts its items side by side, stack() one under the other, with no box, straight in a display or inside a section: pieces, sections, other rows and stacks, and on a page its blocks and its grids. A row written from a screen is a row from that screen up and a stack under it. horizontalAlignment() places the group in its room and aligns its text, which the text of its items inherits, as CSS text-align does; a text of a stack that says its own stands at that side of the stack, and in a row where the row places it; verticalAlignment() aligns the items of a row with one another; gap() is the space between the items. Each takes from: Screen. They are in a display, on a page and in a cell.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('An avatar beside a name, the pair in the center', fn () => [
                $this->display->row([
                    $this->display->avatar(self::PICTURE, 'Acme Loom')->size(Size::Large),
                    $this->display->text('Acme Loom')->size(Size::Large)->weight(Weight::Bold),
                ])->horizontalAlignment(HorizontalAlignment::Center)->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small),
            ]),
            StoryCase::display('A stack in the center: its text centered too, in every line', fn () => [
                $this->display->stack([
                    $this->display->avatar(self::PICTURE, 'Acme Loom')->size(Size::ExtraLarge),
                    $this->display->text('Acme Loom')->size(Size::Large)->weight(Weight::Bold),
                    $this->display->text('Weaves the cloth of the whole valley since 1890, on looms that keep the warp tight on long runs, and ships it to every city on the coast, by rail in the winter and by sea when the weather allows, in bales that keep it dry for weeks.')->color(Color::Muted),
                ])->horizontalAlignment(HorizontalAlignment::Center)->gap(Size::Small),
            ]),
            StoryCase::display('A row from Screen::Medium: a stack under it', fn () => [
                $this->display->row([
                    $this->display->avatar(self::PICTURE, 'Acme Loom')->size(Size::Large),
                    $this->display->text('Acme Loom')->size(Size::Large)->weight(Weight::Bold),
                    $this->display->badge('Customer', Color::Success),
                ], from: Screen::Medium)->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small),
            ]),
            StoryCase::display('The gap: the one of the display, small, extra large', fn () => [
                $this->display->row([$this->display->badge('Open'), $this->display->badge('In review', Color::Info), $this->display->badge('Overdue', Color::Danger)]),
                $this->display->row([$this->display->badge('Open'), $this->display->badge('In review', Color::Info), $this->display->badge('Overdue', Color::Danger)])->gap(Size::Small),
                $this->display->row([$this->display->badge('Open'), $this->display->badge('In review', Color::Info), $this->display->badge('Overdue', Color::Danger)])->gap(Size::ExtraLarge),
            ]),
            StoryCase::display('Nested: a row of an avatar and a stack of a name and its city', fn () => [
                $this->display->row([
                    $this->display->avatar(self::PICTURE, 'Acme Loom')->size(Size::ExtraLarge),
                    $this->display->stack([
                        $this->display->text('Acme Loom')->size(Size::Large)->weight(Weight::Bold),
                        $this->display->text('Lisbon')->color(Color::Muted),
                    ])->gap(Size::Small),
                ])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Medium),
            ]),
            StoryCase::display('A stack gives its text a colour, a size and a weight, which its texts inherit, and one that says its own keeps it; a row of badges goes on a new line where they do not fit', fn () => [
                $this->display->stack([
                    $this->display->text('Acme Loom')->label('Inherits'),
                    $this->display->text('Overdue')->color(Color::Danger)->label('Says its own'),
                ])->color(Color::Muted)->size(Size::Large)->weight(Weight::Bold),
                $this->display->row([
                    $this->display->badge('Weaving'), $this->display->badge('Dyeing', Color::Info), $this->display->badge('Spinning', Color::Success),
                    $this->display->badge('Shipping', Color::Warning), $this->display->badge('Billing', Color::Danger), $this->display->badge('Mending'),
                ])->gap(Size::Small)->wrap(),
            ]),
            StoryCase::table(
                'In a cell: an avatar beside a name, in the middle of each other',
                fn () => [
                    $this->column->raw('name', self::customer(...)),
                    $this->column->text('city'),
                ],
                rows: [
                    ['id' => 1, 'name' => 'Ada Lovelace', 'city' => 'London'],
                    ['id' => 2, 'name' => 'Grace Hopper', 'city' => 'New York'],
                ],
            ),
        ];
    }

    /**
     * @return list<Piece>
     */
    private static function customer(CellFactory $cell, GalleryRow $customer): array
    {
        return [
            $cell->row([
                $cell->avatar(null, $customer->text('name') ?? ''),
                $cell->text($customer->text('name')),
            ])->verticalAlignment(VerticalAlignment::Center)->gap(Size::Small),
        ];
    }
}
