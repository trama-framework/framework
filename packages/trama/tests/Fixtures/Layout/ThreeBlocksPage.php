<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Pages\EventTable;

/** Three blocks, each reading an API of its own: the first customer, the events, and the second customer. */
final class ThreeBlocksPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Three blocks';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->display(fn (DisplayFactory $display, Customer $customer): array => [
                $display->text($customer->name)->label('First'),
            ])->record(CustomerSource::class, '1')->withPage(),
            $block->table(EventTable::class)->withPage(),
            $block->display(fn (DisplayFactory $display, Customer $customer): array => [
                $display->text($customer->name)->label('Second'),
            ])->record(CustomerSource::class, '2')->withPage(),
        ];
    }
}
