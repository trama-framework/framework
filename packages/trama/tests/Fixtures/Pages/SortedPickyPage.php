<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** The same block as the open page, on a route whose middleware the router sorts. */
final class SortedPickyPage extends Page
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
