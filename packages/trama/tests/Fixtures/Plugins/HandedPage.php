<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;
use Trama\Tests\Fixtures\Pages\EmptyPage;

/** The empty page again, for a route of its own: a page is registered in one route. */
final class HandedPage extends Page
{
    public function title(DataContext $context): string
    {
        return new EmptyPage()->title($context);
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return new EmptyPage()->blocks($block, $context);
    }
}
