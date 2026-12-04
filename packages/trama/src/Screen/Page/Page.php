<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Block\TableBlock;

/**
 * One screen of a panel, extended by a project. Every screen is a page: a
 * title and a list of blocks, drawn inside the shell of the panel.
 *
 * A page is registered at an address by a resource, or by pages() of the panel.
 */
abstract class Page
{
    /**
     * The title of the page, shown above its content and in the browser tab.
     *
     * @param  DataContext<Model>  $context
     */
    abstract public function title(DataContext $context): string;

    /**
     * The content of the page: its blocks, in the order they are drawn.
     *
     * @param  DataContext<Model>  $context
     * @return list<TableBlock>
     */
    abstract public function blocks(BlockFactory $block, DataContext $context): array;
}
