<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Actions;

use Closure;
use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** A page whose blocks a test writes, in the configuration "actions-blocks", as a function of the block factory. */
final class ActionsPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Actions';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        $blocks = config('actions-blocks');

        return $blocks instanceof Closure ? $blocks($block) : [$block->table(BlockableTable::class)];
    }
}
