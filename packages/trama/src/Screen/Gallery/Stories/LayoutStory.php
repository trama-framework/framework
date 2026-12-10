<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Color;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCityTable;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/**
 * @internal
 */
final class LayoutStory extends Story
{
    public function __construct(private BlockFactory $block) {}

    public function title(): string
    {
        return 'Columns and sections';
    }

    public function description(): string
    {
        return 'Organisers that place the blocks of a page. Columns put them side by side, equal or in the proportions widths() gives, and stack them in the written order on a narrow screen. Columns that stretch() give each of them the height of the tallest of their row. A section groups them in a box with a title; flush, its blocks fill it from edge to edge; verticalAlignment() places them at the top, in the middle or at the bottom of the height it has. They nest.';
    }

    public function cases(): array
    {
        return [
            StoryCase::layout('Columns with widths', fn () => $this->block->columns([
                $this->block->display(fn (DisplayFactory $display): array => [
                    $display->value('Order', '#1042')->size(Size::Large)->weight(Weight::Bold),
                    $display->value('Placed on', '3 Dec 2026'),
                    $display->value('Status', 'Paid')->color(Color::Success),
                ]),
                $this->block->display(fn (DisplayFactory $display): array => [
                    $display->value('Customer', 'Acme Ltd'),
                    $display->value('City', 'Lisbon'),
                ]),
            ])->widths([2, 1])),
            StoryCase::layout('Equal columns', fn () => $this->block->columns([
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Open', '12')->size(Size::ExtraLarge)]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('In review', '4')->size(Size::ExtraLarge)->color(Color::Info)]),
                $this->block->display(fn (DisplayFactory $display): array => [$display->value('Overdue', '2')->size(Size::ExtraLarge)->color(Color::Danger)]),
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
            StoryCase::layout('Sections in columns', fn () => $this->block->columns([
                $this->block->section('Order', [
                    $this->block->display(fn (DisplayFactory $display): array => [
                        $display->value('Number', '#1042')->weight(Weight::Bold),
                        $display->value('Total', '€ 1,204.00')->size(Size::Large),
                    ]),
                ]),
                $this->block->section('Customer', [
                    $this->block->display(fn (DisplayFactory $display): array => [
                        $display->value('Name', 'Acme Ltd'),
                    ]),
                ]),
            ])->widths([2, 1])),
            StoryCase::layout('Columns that stretch: each section the height of the tallest', fn () => $this->block->columns([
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
            StoryCase::layout('Where a stretched section places what it holds: at the top, in the middle, at the bottom', fn () => $this->block->columns([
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
