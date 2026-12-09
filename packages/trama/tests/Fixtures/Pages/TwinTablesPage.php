<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

final class TwinTablesPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'The same table twice after the first';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(GroupTable::class)->withPage(),
            $block->table(CustomerTable::class)->withPage(),
            $block->table(CustomerTable::class)->withPage(),
        ];
    }
}
