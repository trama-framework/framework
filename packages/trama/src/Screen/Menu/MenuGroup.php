<?php

declare(strict_types=1);

namespace Trama\Screen\Menu;

/**
 * A group of the menu of a panel: a label and the items under it.
 */
final readonly class MenuGroup
{
    /**
     * @internal A project builds a group with the menu factory.
     *
     * @param  list<MenuItem>  $items
     */
    public function __construct(
        public string $label,
        public array $items,
    ) {}
}
