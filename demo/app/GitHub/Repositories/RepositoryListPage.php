<?php

declare(strict_types=1);

namespace App\GitHub\Repositories;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

final class RepositoryListPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Repositories';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->table(RepositoryTable::class),
        ];
    }
}
