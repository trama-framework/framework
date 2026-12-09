<?php

declare(strict_types=1);

namespace App\GitHub\Issues;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

final class IssueListPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Issues';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(IssueTable::class),
        ];
    }
}
