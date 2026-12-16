<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** The page whose blocks a test writes, again, for a route of its own behind a guard: a page is registered in one route. */
final class GuardedLayoutPage extends Page
{
    public function title(DataContext $context): string
    {
        return new ConfiguredLayoutPage()->title($context);
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return new ConfiguredLayoutPage()->blocks($block, $context);
    }
}
