<?php

declare(strict_types=1);

namespace Trama\Screen\Menu;

use Trama\Screen\Icon\IconSet;
use Trama\Screen\Page\Page;

/**
 * One item of the menu of a panel: a label that leads to a page.
 */
final class MenuItem
{
    /** @internal */
    public private(set) ?IconSet $icon = null;

    /**
     * @internal A project builds an item with the menu factory.
     *
     * @param  class-string<Page>  $pageClass
     */
    public function __construct(
        public readonly string $label,
        public readonly string $pageClass,
    ) {}

    /**
     * The icon drawn before the label: a case of Icon, or of an enum of the
     * project that implements IconSet.
     */
    public function icon(IconSet $icon): static
    {
        $this->icon = $icon;

        return $this;
    }
}
