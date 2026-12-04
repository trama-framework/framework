<?php

declare(strict_types=1);

namespace Trama\Screen\Menu;

use Trama\Screen\Page\Page;

/**
 * Builds the menu of a panel: items that lead to pages, and groups of items.
 */
final readonly class MenuFactory
{
    /**
     * An item that leads to a page. The page is one the panel registered, in
     * a resource or in its own pages().
     *
     * @param  class-string<Page>  $pageClass
     */
    public function item(string $label, string $pageClass): MenuItem
    {
        return new MenuItem($label, $pageClass);
    }

    /**
     * A group of items under a label. A click on the label folds the group.
     *
     * @param  list<MenuItem>  $items
     */
    public function group(string $label, array $items): MenuGroup
    {
        return new MenuGroup($label, $items);
    }
}
