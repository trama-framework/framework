<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** A page that shows records of an API. Written with no guard, it has nobody to ask the API as. */
final class OpenTablePage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Customers, for anybody';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(CustomerTable::class)->withPage(),
        ];
    }
}
