<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Data\Model;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\GalleryCitySource;
use Trama\Screen\Gallery\GalleryCityTable;
use Trama\Screen\Gallery\GalleryPictures;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Screen;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/**
 * @internal
 */
final class GridStory extends Story
{
    public function __construct(private BlockFactory $block) {}

    public function title(): string
    {
        return 'Grid';
    }

    public function description(): string
    {
        return 'A grid places the blocks and the pieces of a page, with no box: columns() says how many columns it has from a screen up, and each item how many it takes with span() and where it begins with start(); spanFull() takes the whole row. Without columns(), one column, as a grid of CSS. Under the narrowest screen written, everything stacks in the written order. A grid is of a page only: a display and a cell of a table have none. horizontalAlignment() places each item in its cell, a picture too, and aligns their text: at the center or at the right an item is as wide as what it holds, up to its cell and never wider; at the left, or with nothing written, it fills its cell. A text that says its own horizontalAlignment() stands at that side of its cell, whatever its grid says; a picture has none and follows the grid. How things look may change with the screen too: size(), spacing() and horizontalAlignment() take from: Screen. A grid stretched, verticalAlignment(VerticalAlignment::Stretch), gives each item the height of the tallest of its row; stack() puts blocks one under the other as one item. A section is columns in a box, with a head when it has a title: it has columns(), and its items span() and start(), as a grid has; with no columns() it has one, its items one under the other. It is the same section on a page and in a display, where it is the box: a display draws none. Its horizontalAlignment() places each of its items across its cell, as a grid does. They nest.';
    }

    public function cases(): array
    {
        return [
            StoryCase::layout('Three equal items in a grid of three from Screen::Medium, one column under it', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('12')->size(Size::ExtraLarge)->label('Open')])]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('4')->size(Size::ExtraLarge)->color(Color::Info)->label('In review')])]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('2')->size(Size::ExtraLarge)->color(Color::Danger)->label('Overdue')])]),
            ])->columns(3, from: Screen::Medium)),
            StoryCase::layout('Spans: an item two columns wide in a grid of three', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [
                    $display->section([
                        $display->text('#1042')->size(Size::Large)->weight(Weight::Bold)->label('Order'),
                        $display->text('3 Dec 2026')->label('Placed on'),
                        $display->text('Paid')->color(Color::Success)->label('Status'),
                    ])->columns(3, from: Screen::Small),
                ])->span(2, from: Screen::Medium),
                $this->block->display(fn (DisplayFactory $display): array => [
                    $display->section([
                        $display->text('Acme Ltd')->label('Customer'),
                        $display->text('Lisbon')->label('City'),
                    ])->columns(2, from: Screen::Small),
                ]),
            ])->columns(3, from: Screen::Medium)),
            StoryCase::layout('Three items in a grid of four: the last column stays empty', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('12')->size(Size::ExtraLarge)->label('Open')])]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('4')->size(Size::ExtraLarge)->color(Color::Info)->label('In review')])]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('2')->size(Size::ExtraLarge)->color(Color::Danger)->label('Overdue')])]),
            ])->columns(4, from: Screen::Medium)),
            StoryCase::layout('start(): an item begins at the third column, the room before it left empty', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('12')->size(Size::ExtraLarge)->label('Open')])]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('2')->size(Size::ExtraLarge)->color(Color::Danger)->label('Overdue')])])->start(3, from: Screen::Medium),
            ])->columns(3, from: Screen::Medium)),
            StoryCase::layout('spanFull(): an item takes the whole row, the others share the next', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('Acme Ltd')->size(Size::Large)->weight(Weight::Bold)->label('Customer')])])->spanFull(),
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('12')->label('Open')])]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('4')->label('In review')])]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('2')->label('Overdue')])]),
            ])->columns(3, from: Screen::Medium)),
            StoryCase::layout('horizontalAlignment(): a picture and a text with nothing written, where they fill their cells, in the center, at the right, and in the center from Screen::Medium', fn () => $this->block->stack([
                $this->block->grid([
                    $this->block->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
                    $this->block->text('Acme Loom')->label('Nothing written'),
                ])->columns(2),
                $this->block->grid([
                    $this->block->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
                    $this->block->text('Acme Loom')->label('In the center'),
                ])->columns(2)->horizontalAlignment(HorizontalAlignment::Center),
                $this->block->grid([
                    $this->block->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
                    $this->block->text('Acme Loom')->label('At the right'),
                ])->columns(2)->horizontalAlignment(HorizontalAlignment::Right),
                $this->block->grid([
                    $this->block->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
                    $this->block->text('Acme Loom')->label('In the center from Screen::Medium'),
                ])->columns(2)->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Medium),
            ])),
            StoryCase::layout('horizontalAlignment() of an item: in a grid in the center, a picture in the center of its column and a name that says Left at the left of its two; in a stack in the center, a text that says Left at the left and one that says nothing in the center', fn () => $this->block->stack([
                $this->block->grid([
                    $this->block->image(GalleryPictures::LOGO, 'Acme')->size(Size::Small),
                    $this->block->text('Acme Loom')->size(Size::Large)->span(2)->horizontalAlignment(HorizontalAlignment::Left),
                ])->columns(3)->horizontalAlignment(HorizontalAlignment::Center)->verticalAlignment(VerticalAlignment::Center),
                $this->block->separator()->spacing(Size::Medium),
                $this->block->stack([
                    $this->block->text('Says Left')->horizontalAlignment(HorizontalAlignment::Left),
                    $this->block->text('Says nothing'),
                ])->horizontalAlignment(HorizontalAlignment::Center),
            ])),
            StoryCase::layout('Screens over screens: two columns from Screen::Small, four from Screen::Large, an item two wide from Screen::Large', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('12')->size(Size::ExtraLarge)->label('Open')])])->span(2, from: Screen::Large),
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('4')->size(Size::ExtraLarge)->label('In review')])]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('2')->size(Size::ExtraLarge)->label('Overdue')])]),
            ])->columns(2, from: Screen::Small)->columns(4, from: Screen::Large)),
            StoryCase::layout('How things look changes by screen: a name large, extra large from Screen::Large; a number centered from Screen::Medium; a line with more space from Screen::Large', fn () => $this->block->display(fn (DisplayFactory $display): array => [
                $display->text('Acme Ltd')->size(Size::Large)->size(Size::ExtraLarge, from: Screen::Large)->weight(Weight::Bold),
                $display->separator()->spacing(Size::Small)->spacing(Size::Large, from: Screen::Large),
                $display->stack([$display->text('12')->size(Size::Large)->size(Size::ExtraLarge, from: Screen::Medium)->label('Open')])->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Medium),
            ])),
            StoryCase::layout('A stack beside a display, in a grid that stretches: a display that stretches gives its height to the section it holds, as tall as the two of the stack', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [
                    $display->section([
                        $display->text('Acme Ltd')->size(Size::ExtraLarge)->weight(Weight::Bold)->label('Customer'),
                        $display->separator()->spacing(Size::Medium),
                        $display->text('Lisbon')->label('City'),
                    ]),
                ])->verticalAlignment(VerticalAlignment::Stretch),
                $this->block->stack([
                    $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('12')->size(Size::ExtraLarge)->label('Open', fn (LabelStyle $label) => $label->below())])])->verticalAlignment(VerticalAlignment::Stretch),
                    $this->block->display(fn (DisplayFactory $display): array => [$display->section([$display->text('2')->size(Size::ExtraLarge)->color(Color::Danger)->label('Overdue', fn (LabelStyle $label) => $label->below())])])->verticalAlignment(VerticalAlignment::Stretch),
                ])->span(2, from: Screen::Medium),
            ])->columns(3, from: Screen::Medium)->verticalAlignment(VerticalAlignment::Stretch)),
            // The same source and the same id are the same reference: the record is read once for both.
            StoryCase::layout('Two displays of one record: a reference, read once for both', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display, ?Model $city): array => [$display->section([$display->text($city instanceof GalleryCity ? $city->name : null)->size(Size::Large)->label('City')])])->record($this->block->record(GalleryCitySource::class, 'lisbon')),
                $this->block->display(fn (DisplayFactory $display, ?Model $city): array => [$display->section([$display->text($city?->id)->label('In an address')])])->record($this->block->record(GalleryCitySource::class, 'lisbon')),
            ])->columns(2, from: Screen::Medium)),
            StoryCase::layout('A section with columns, on a page: columns in a box, an item two columns wide, from Screen::Medium', fn () => $this->block->section([
                $this->block->text('Acme Ltd')->span(2, from: Screen::Medium)->label('Customer'),
                $this->block->text('Lisbon')->label('City'),
                $this->block->text('12')->label('Open'),
                $this->block->text('4')->label('In review'),
                $this->block->text('2')->label('Overdue'),
            ])->columns(3, from: Screen::Medium)->title('Customer')),
            StoryCase::layout('A section with a display: one box, the one of the section', fn () => $this->block->section([
                $this->block->display(fn (DisplayFactory $display): array => [
                    $display->text('Team')->color(Color::Primary)->label('Plan'),
                    $display->text('1 Jan 2027')->label('Next invoice'),
                ]),
            ])->title('Billing')),
            StoryCase::layout('A flush section with a table: the table fills it from edge to edge', fn () => $this->block->section([
                $this->block->table(GalleryCityTable::class),
            ])->title('Cities')->flush()),
            StoryCase::layout('horizontalAlignment() of a section: in the center and at the right each block is as wide as what it holds, a text and a table', fn () => $this->block->grid([
                $this->block->section([
                    $this->block->text('The cities Acme Loom ships to.'),
                    $this->block->table(GalleryCityTable::class),
                ])->title('In the center')->horizontalAlignment(HorizontalAlignment::Center),
                $this->block->section([
                    $this->block->text('The cities Acme Loom ships to.'),
                    $this->block->table(GalleryCityTable::class),
                ])->title('At the right')->horizontalAlignment(HorizontalAlignment::Right),
            ])->columns(2, from: Screen::Large)),
            StoryCase::layout('A flush section with two blocks: a line parts them', fn () => $this->block->section([
                $this->block->table(GalleryCityTable::class),
                $this->block->table(GalleryCityTable::class),
            ])->title('Acme Loom')->flush()),
            StoryCase::layout('Sections in a grid', fn () => $this->block->grid([
                $this->block->section([
                    $this->block->display(fn (DisplayFactory $display): array => [
                        $display->text('#1042')->weight(Weight::Bold)->label('Number'),
                        $display->text('€ 1,204.00')->size(Size::Large)->label('Total'),
                    ]),
                ])->title('Order')->span(2, from: Screen::Medium),
                $this->block->section([
                    $this->block->display(fn (DisplayFactory $display): array => [
                        $display->text('Acme Ltd')->label('Name'),
                    ]),
                ])->title('Customer'),
            ])->columns(3, from: Screen::Medium)),
            StoryCase::layout('A grid that stretches: each section the height of the tallest of its row', fn () => $this->block->grid([
                $this->block->section([
                    $this->block->display(fn (DisplayFactory $display): array => [
                        $display->text('#1042')->weight(Weight::Bold)->label('Number'),
                    ]),
                ])->title('Order'),
                $this->block->section([
                    $this->block->display(fn (DisplayFactory $display): array => [
                        $display->text('Acme Freight')->label('Carrier'),
                        $display->text('12 Loom Street, Lisbon')->label('Address'),
                        $display->text('9 Dec 2026')->label('Arrives'),
                    ]),
                ])->title('Shipping'),
            ])->columns(2, from: Screen::Medium)->verticalAlignment(VerticalAlignment::Stretch)),
            StoryCase::layout('Where a stretched section places what it holds: at the top, in the middle, at the bottom', fn () => $this->block->grid([
                $this->block->section([
                    $this->block->display(fn (DisplayFactory $display): array => [$display->text('12')->size(Size::Large)->label('Open')]),
                ])->title('At the top'),
                $this->block->section([
                    $this->block->display(fn (DisplayFactory $display): array => [$display->text('4')->size(Size::Large)->label('In review')]),
                ])->title('In the middle')->verticalAlignment(VerticalAlignment::Center),
                $this->block->section([
                    $this->block->display(fn (DisplayFactory $display): array => [$display->text('2')->size(Size::Large)->label('Overdue')]),
                ])->title('At the bottom')->verticalAlignment(VerticalAlignment::Bottom),
                $this->block->section([
                    $this->block->display(fn (DisplayFactory $display): array => [
                        $display->text('64')->label('Customers'),
                        $display->text('8')->label('Cities'),
                        $display->text('3')->label('Looms'),
                    ]),
                ])->title('The tallest'),
            ])->columns(4, from: Screen::Medium)->verticalAlignment(VerticalAlignment::Stretch)),
        ];
    }
}
