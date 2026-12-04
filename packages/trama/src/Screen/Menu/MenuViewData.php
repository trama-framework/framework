<?php

declare(strict_types=1);

namespace Trama\Screen\Menu;

/**
 * The menu of a panel, as the view of the sidebar receives it.
 *
 * @internal
 */
final readonly class MenuViewData
{
    /**
     * @param  list<MenuGroupViewData>  $groups  in the order they are drawn
     */
    public function __construct(public array $groups) {}
}
