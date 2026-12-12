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

/** Three blocks that load apart, a table, a display and another table: the page is drawn with their skeletons. */
final class ShopLazyPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Three blocks apart';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(CustomerTable::class),
            $block->display(fn (DisplayFactory $display, ?Customer $customer): array => [
                $display->text($customer?->name)->label('Name'),
                $display->text($customer?->email)->label('Email'),
            ])->record(CustomerSource::class, '1'),
            $block->table(EventTable::class),
        ];
    }
}
