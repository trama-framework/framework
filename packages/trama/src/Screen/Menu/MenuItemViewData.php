<?php

declare(strict_types=1);

namespace Trama\Screen\Menu;

use Illuminate\Contracts\Support\Htmlable;

/**
 * One item of the menu, as the view of the sidebar receives it.
 *
 * @internal
 */
final readonly class MenuItemViewData
{
    /**
     * @param  ?Htmlable  $icon  the icon already drawn, or null when the item has none
     * @param  bool  $current  whether it leads to the page being shown
     */
    public function __construct(
        public string $label,
        public string $url,
        public ?Htmlable $icon,
        public bool $current,
    ) {}
}
