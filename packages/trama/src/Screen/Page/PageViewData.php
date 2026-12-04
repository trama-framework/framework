<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Trama\Screen\Menu\MenuViewData;
use Trama\Screen\Panel\PanelShellData;

/**
 * What the view of a page receives: the shell of the panel, the menu, the
 * title and the blocks to place. It holds nothing a block shows.
 *
 * @internal
 */
final readonly class PageViewData
{
    /**
     * @param  ?MenuViewData  $menu  null when the panel has nothing to navigate
     * @param  list<BlockViewData>  $blocks
     */
    public function __construct(
        public PanelShellData $shell,
        public ?MenuViewData $menu,
        public string $title,
        public array $blocks,
    ) {}
}
