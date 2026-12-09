<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;

final class TwoFilteredPage extends FilteredPages
{
    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(WholeListTable::class)->withPage(),
            $block->table(BlockedFirstTable::class)->withPage(),
        ];
    }
}
