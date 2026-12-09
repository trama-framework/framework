<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Layout;

use Closure;
use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** A page whose blocks a test writes, in the configuration "layout-blocks", as a function of the block factory. */
final class ConfiguredLayoutPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Configured layout';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        $blocks = config('layout-blocks');

        return $blocks instanceof Closure ? $blocks($block) : [];
    }
}
