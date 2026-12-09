<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** A page behind a guard of the project, with one block. */
final class VipPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'For a few';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(GroupTable::class)->withPage(),
        ];
    }
}
