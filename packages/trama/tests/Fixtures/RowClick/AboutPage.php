<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\RowClick;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** A page whose route has no name between braces. */
final class AboutPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'About the looms';
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->text('Every loom of Acme.'),
        ];
    }
}
