<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Trama\Data\DataContext;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Page\Page;

/** A page for anybody: it says who its context has, or that it has nobody. */
final class OpenPage extends Page
{
    public function title(DataContext $context): string
    {
        return 'Open to '.($context->session === null ? 'nobody in particular' : $context->session->user->name);
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [];
    }
}
