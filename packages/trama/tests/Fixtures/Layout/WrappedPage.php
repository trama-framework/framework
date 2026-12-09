<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;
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
            $block->columns([
                $block->section('Customers', [
                    $block->table(CustomerTable::class)->withPage(),
                ]),
                $block->section('The third customer', [
                    $block->display(fn (DisplayFactory $display, Customer $customer): array => [
                        $display->value('Name', $customer->name),
                    ])->record(CustomerSource::class, '3')->withPage(),
                ]),
            ])->widths([2, 1]),
            $block->section('Events', [
                $block->table(EventTable::class)->withPage(),
            ]),
        ];
    }
}
