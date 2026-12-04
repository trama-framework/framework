<?php

declare(strict_types=1);

namespace App\Customers;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

final class CustomerListPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Customers';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(CustomerTable::class),
        ];
    }
}
