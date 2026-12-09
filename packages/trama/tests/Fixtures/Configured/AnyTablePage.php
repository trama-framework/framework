<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Configured;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;
use Trama\Screen\Table\Table;

/** A page with the one table a test names, in config('configured-table'). */
final class AnyTablePage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Customers';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        /** @var class-string<Table> $table */
        $table = config('configured-table');

        return [
            $block->table($table)->withPage(),
        ];
    }
}
