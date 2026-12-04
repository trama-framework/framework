<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** A page with a title and no block. */
final class EmptyPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Nothing yet';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [];
    }
}
