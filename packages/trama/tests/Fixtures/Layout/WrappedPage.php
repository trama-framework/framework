<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;
use Trama\Screen\Screen;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EventTable;

/** The blocks of FlatPage, in the same order, wrapped: two columns of sections, and the last table in a section. */
final class WrappedPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Wrapped';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->grid([
                $block->section('Customers', [
                    $block->table(CustomerTable::class)->withPage(),
                ])->span(2, from: Screen::Medium),
                $block->section('The third customer', [
                    $block->display(fn (DisplayFactory $display, Customer $customer): array => [
                        $display->value('Name', $customer->name),
                    ])->record(CustomerSource::class, '3')->withPage(),
                ]),
            ])->columns(3, from: Screen::Medium),
            $block->section('Events', [
                $block->table(EventTable::class)->withPage(),
            ]),
        ];
    }
}
