<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Displays;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** The card of the first customer again, for a route of its own behind a guard: a page is registered in one route. */
final class GuardedCardPage extends Page
{
    public function title(DataContext $context): string
    {
        return new CustomerCardPage()->title($context);
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return new CustomerCardPage()->blocks($block, $context);
    }
}
