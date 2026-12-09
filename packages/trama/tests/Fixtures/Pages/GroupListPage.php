<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** A page with two blocks, and no resource. */
final class GroupListPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Groups';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(GroupTable::class)->withPage(),
            $block->table(GroupTable::class)->withPage(),
        ];
    }
}
