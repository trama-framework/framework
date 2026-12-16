<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\RowClick;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

final class PlainLoomListPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Looms';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(PlainLoomTable::class)->withPage(),
        ];
    }
}
