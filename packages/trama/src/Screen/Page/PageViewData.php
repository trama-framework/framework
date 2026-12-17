<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;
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
     * @param  list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>  $blocks  the blocks, and the organisers that place them, in the order written; a simple piece comes drawn
     * @param  ?Htmlable  $footer  what the plugins of the panel show at the foot of the page, drawn when the shell gets there
     * @param  ?Htmlable  $sidebarFooter  what the plugins of the panel show at the foot of the sidebar, drawn when the shell gets there
     * @param  string  $panelClass  the panel of the page, where a page opened over it stands; the empty text for a page with nothing that opens one
     */
    public function __construct(
        public PanelShellData $shell,
        public ?MenuViewData $menu,
        public string $title,
        public array $blocks,
        public ?Htmlable $footer = null,
        public ?Htmlable $sidebarFooter = null,
        public string $panelClass = '',
    ) {}
}
