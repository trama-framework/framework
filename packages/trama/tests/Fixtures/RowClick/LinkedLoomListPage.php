<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\RowClick;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** The looms, whose rows open a page, and whose workshop leads to another. */
final class LinkedLoomListPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Linked looms';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(LinkedLoomTable::class)->withPage(),
        ];
    }
}
