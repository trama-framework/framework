<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** An open page with a block whose source is not an API. */
final class PickyPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'For anybody';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(PickyTable::class)->withPage(),
        ];
    }
}
