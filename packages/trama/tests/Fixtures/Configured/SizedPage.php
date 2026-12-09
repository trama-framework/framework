<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** Two tables whose page sizes the person chooses: the customers, and the customers again. */
final class SizedPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Sized';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(SizedTable::class)->withPage(),
            $block->table(SizedTwinTable::class)->withPage(),
        ];
    }
}
