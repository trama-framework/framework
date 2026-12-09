<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

final class ChangingPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Customers';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(ChangingTable::class)->withPage(),
        ];
    }
}
