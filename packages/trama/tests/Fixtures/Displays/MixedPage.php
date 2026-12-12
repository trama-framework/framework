<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Displays;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Page\Page;
use Trama\Tests\Fixtures\Data\Customer;
use Trama\Tests\Fixtures\Data\CustomerSource;
use Trama\Tests\Fixtures\Pages\CustomerTable;
use Trama\Tests\Fixtures\Pages\EventTable;

/** A table, a display and another table: a display takes no name in the address, and the tables keep theirs. */
final class MixedPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Mixed';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(CustomerTable::class)->withPage(),
            $block->display(fn (DisplayFactory $display, Customer $customer): array => [
                $display->text($customer->name)->label('Name'),
            ])->record(CustomerSource::class, '3')->withPage(),
            $block->table(EventTable::class)->withPage(),
        ];
    }
}
