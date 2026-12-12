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
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\HorizontalAlignment;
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
        return 'A grid places the blocks of a page, and the values of a display: columns() says how many columns it has from a screen up, and each item how many it takes with span() and where it begins with start(); spanFull() takes the whole row. Without columns(), as many equal columns as items from Screen::Medium. Under the narrowest screen written, everything stacks in the written order. How things look may change with the screen too: size(), spacing() and horizontalAlignment() take from: Screen. A grid that stretch()es gives each item the height of the tallest of its row; stack() puts blocks one under the other as one item. A section groups blocks in a box with a title. They nest.';
    }

    public function cases(): array
    {
        return [
            StoryCase::layout('Equal items: as many columns as items, from Screen::Medium', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Open', '12')->size(Size::ExtraLarge)]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('In review', '4')->size(Size::ExtraLarge)->color(Color::Info)]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Overdue', '2')->size(Size::ExtraLarge)->color(Color::Danger)]),
            ])),
            StoryCase::layout('Spans: an item two columns wide in a grid of three', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [
                    $display->value('Order', '#1042')->size(Size::Large)->weight(Weight::Bold),
                    $display->value('Placed on', '3 Dec 2026'),
                    $display->value('Status', 'Paid')->color(Color::Success),
                ])->span(2, from: Screen::Medium),
                $this->block->display(fn (DisplayFactory $display): array => [
                    $display->value('Customer', 'Acme Ltd'),
                    $display->value('City', 'Lisbon'),
                ]),
            ])->columns(3, from: Screen::Medium)),
            StoryCase::layout('Three items in a grid of four: the last column stays empty', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Open', '12')->size(Size::ExtraLarge)]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('In review', '4')->size(Size::ExtraLarge)->color(Color::Info)]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Overdue', '2')->size(Size::ExtraLarge)->color(Color::Danger)]),
            ])->columns(4, from: Screen::Medium)),
            StoryCase::layout('start(): an item begins at the third column, the room before it left empty', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Open', '12')->size(Size::ExtraLarge)]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Overdue', '2')->size(Size::ExtraLarge)->color(Color::Danger)])->start(3, from: Screen::Medium),
            ])->columns(3, from: Screen::Medium)),
            StoryCase::layout('spanFull(): an item takes the whole row, the others share the next', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Customer', 'Acme Ltd')->size(Size::Large)->weight(Weight::Bold)])->spanFull(),
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Open', '12')]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('In review', '4')]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Overdue', '2')]),
            ])->columns(3, from: Screen::Medium)),
            StoryCase::layout('Screens over screens: two columns from Screen::Small, four from Screen::Large, an item two wide from Screen::Large', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Open', '12')->size(Size::ExtraLarge)])->span(2, from: Screen::Large),
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('In review', '4')->size(Size::ExtraLarge)]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Overdue', '2')->size(Size::ExtraLarge)]),
            ])->columns(2, from: Screen::Small)->columns(4, from: Screen::Large)),
            StoryCase::layout('How things look changes by screen: a name large, extra large from Screen::Large; a number centered from Screen::Medium; a line with more space from Screen::Large', fn () => $this->block->display(fn (DisplayFactory $display): array => [
                $display->text('Acme Ltd')->size(Size::Large)->size(Size::ExtraLarge, from: Screen::Large)->weight(Weight::Bold),
                $display->separator()->spacing(Size::Small)->spacing(Size::Large, from: Screen::Large),
                $display->value('Open', '12')->size(Size::Large)->size(Size::ExtraLarge, from: Screen::Medium)->horizontalAlignment(HorizontalAlignment::Center, from: Screen::Medium),
            ])),
            StoryCase::layout('A stack beside a display, in a grid that stretches: the display as tall as the two of the stack', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display): array => [
                    $display->value('Customer', 'Acme Ltd')->size(Size::ExtraLarge)->weight(Weight::Bold),
                    $display->separator()->spacing(Size::Medium),
                    $display->value('City', 'Lisbon'),
                ]),
                $this->block->stack([
                    $this->block->display(fn (DisplayFactory $display): array => [$display->value('Open', '12')->size(Size::ExtraLarge)->labelBelow()]),
                    $this->block->display(fn (DisplayFactory $display): array => [$display->value('Overdue', '2')->size(Size::ExtraLarge)->labelBelow()->color(Color::Danger)]),
                ])->span(2, from: Screen::Medium),
            ])->columns(3, from: Screen::Medium)->stretch()),
            // The same source and the same id are the same reference: the record is read once for both.
            StoryCase::layout('Two displays of one record: a reference, read once for both', fn () => $this->block->grid([
                $this->block->display(fn (DisplayFactory $display, ?Model $city): array => [$display->value('City', $city instanceof GalleryCity ? $city->name : null)->size(Size::Large)])->record($this->block->record(GalleryCitySource::class, 'lisbon')),
                $this->block->display(fn (DisplayFactory $display, ?Model $city): array => [$display->value('In an address', $city?->id)])->record($this->block->record(GalleryCitySource::class, 'lisbon')),
            ])),
            StoryCase::layout('A section', fn () => $this->block->section('Billing', [
                $this->block->display(fn (DisplayFactory $display): array => [
                    $display->value('Plan', 'Team')->color(Color::Primary),
                    $display->value('Next invoice', '1 Jan 2027'),
                ]),
            ])),
            StoryCase::layout('A flush section with a table: the table fills it from edge to edge', fn () => $this->block->section('Cities', [
                $this->block->table(GalleryCityTable::class),
            ])->flush()),
            StoryCase::layout('A flush section with a display', fn () => $this->block->section('Billing', [
                $this->block->display(fn (DisplayFactory $display): array => [
                    $display->value('Plan', 'Team')->color(Color::Primary),
                    $display->value('Next invoice', '1 Jan 2027'),
                ]),
            ])->flush()),
            StoryCase::layout('A flush section with two blocks: a line parts them', fn () => $this->block->section('Acme Loom', [
                $this->block->display(fn (DisplayFactory $display): array => [
                    $display->value('Customers', '64')->size(Size::ExtraLarge),
                    $display->value('Cities', '8')->size(Size::ExtraLarge),
                ]),
                $this->block->table(GalleryCityTable::class),
            ])->flush()),
            StoryCase::layout('Sections in a grid', fn () => $this->block->grid([
                $this->block->section('Order', [
                    $this->block->display(fn (DisplayFactory $display): array => [
                        $display->value('Number', '#1042')->weight(Weight::Bold),
                        $display->value('Total', '€ 1,204.00')->size(Size::Large),
                    ]),
                ])->span(2, from: Screen::Medium),
                $this->block->section('Customer', [
                    $this->block->display(fn (DisplayFactory $display): array => [
                        $display->value('Name', 'Acme Ltd'),
                    ]),
                ]),
            ])->columns(3, from: Screen::Medium)),
            StoryCase::layout('A grid that stretches: each section the height of the tallest of its row', fn () => $this->block->grid([
                $this->block->section('Order', [
                    $this->block->display(fn (DisplayFactory $display): array => [
                        $display->value('Number', '#1042')->weight(Weight::Bold),
                    ]),
                ]),
                $this->block->section('Shipping', [
                    $this->block->display(fn (DisplayFactory $display): array => [
                        $display->value('Carrier', 'Acme Freight'),
                        $display->value('Address', '12 Loom Street, Lisbon'),
                        $display->value('Arrives', '9 Dec 2026'),
                    ]),
                ]),
            ])->stretch()),
            StoryCase::layout('Where a stretched section places what it holds: at the top, in the middle, at the bottom', fn () => $this->block->grid([
                $this->block->section('At the top', [
                    $this->block->display(fn (DisplayFactory $display): array => [$display->value('Open', '12')->size(Size::Large)]),
                ]),
                $this->block->section('In the middle', [
                    $this->block->display(fn (DisplayFactory $display): array => [$display->value('In review', '4')->size(Size::Large)]),
                ])->verticalAlignment(VerticalAlignment::Center),
                $this->block->section('At the bottom', [
                    $this->block->display(fn (DisplayFactory $display): array => [$display->value('Overdue', '2')->size(Size::Large)]),
                ])->verticalAlignment(VerticalAlignment::Bottom),
                $this->block->section('The tallest', [
                    $this->block->display(fn (DisplayFactory $display): array => [
                        $display->value('Customers', '64'),
                        $display->value('Cities', '8'),
                        $display->value('Looms', '3'),
                    ]),
                ]),
            ])->stretch()),
        ];
    }
}
