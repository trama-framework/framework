<?php

declare(strict_types=1);

namespace Trama\Screen\Menu;

use Trama\Screen\Page\Page;
use Trama\Screen\Part\HasIcon;
use Trama\Screen\Part\IconPart;

/**
 * One item of the menu of a panel: a label that leads to a page.
 */
final class MenuItem
{
    use HasIcon;

    /** @internal */
    public private(set) ?IconPart $icon = null;

    /**
     * @internal A project builds an item with the menu factory.
     *
     * @param  class-string<Page>  $pageClass
     */
    public function __construct(
        public readonly string $label,
        public readonly string $pageClass,
    ) {}

}
