<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;

final class ShopFilteredPage extends FilteredPages
{
    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(ShopFilteredTable::class)->withPage(),
        ];
    }
}
