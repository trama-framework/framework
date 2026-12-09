<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** An open page with a block, behind a limit of how often it may be asked for. */
final class LimitedPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Not too often';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(PickyTable::class)->withPage(),
        ];
    }
}
