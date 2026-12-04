<?php

declare(strict_types=1);

namespace Trama\Screen\Menu;

/**
 * One group of the menu, as the view of the sidebar receives it.
 *
 * @internal
 */
final readonly class MenuGroupViewData
{
    /**
     * @param  ?string  $label  null for the items that were written outside a group
     * @param  list<MenuItemViewData>  $items
     */
    public function __construct(
        public ?string $label,
        public array $items,
    ) {}
}
