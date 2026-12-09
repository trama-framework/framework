<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

final class EventListPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Activity';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(EventTable::class)->withPage(),
        ];
    }
}
