<?php

declare(strict_types=1);

namespace Trama\Screen\Menu;

use LogicException;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Page\Page;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Panel\PanelPages;

/**
 * Builds what the sidebar receives to draw the menu of a panel.
 *
 * @internal
 */
final readonly class PanelMenu
{
    public function __construct(
        private PanelPages $pages,
        private IconRenderer $icons,
    ) {}

    /**
     * @param  ?class-string<Page>  $currentPageClass  the page being shown, when it is one of the panel
     * @return ?MenuViewData null when there is nothing to draw, and then the panel has no sidebar
     */
    public function data(Panel $panel, ?string $currentPageClass): ?MenuViewData
    {
        $urls = $this->pages->urls($panel::class);
        $groups = [];
        $loose = [];

        foreach ($panel->menu(new MenuFactory) as $entry) {
            if ($entry instanceof MenuItem) {
                $loose[] = $this->item($entry, $urls, $currentPageClass);

                continue;
            }

            // Items written one after the other, outside a group, are drawn together.
            if ($loose !== []) {
                $groups[] = new MenuGroupViewData(null, $loose);
                $loose = [];
            }

            $groups[] = new MenuGroupViewData(
                $entry->label,
                array_map(fn (MenuItem $item): MenuItemViewData => $this->item($item, $urls, $currentPageClass), $entry->items),
            );
        }

        if ($loose !== []) {
            $groups[] = new MenuGroupViewData(null, $loose);
        }

        return $groups === [] ? null : new MenuViewData($groups);
    }

    /**
     * @param  array<class-string<Page>, string>  $urls
     * @param  ?class-string<Page>  $currentPageClass
     */
    private function item(MenuItem $item, array $urls, ?string $currentPageClass): MenuItemViewData
    {
        return new MenuItemViewData(
            label: $item->label,
            url: $urls[$item->pageClass] ?? throw new LogicException("The item [{$item->label}] of the menu leads to [{$item->pageClass}], which the panel did not register."),
            icon: $item->icon === null ? null : $this->icons->render($item->icon, IconSize::Large),
            current: $item->pageClass === $currentPageClass,
        );
    }
}
