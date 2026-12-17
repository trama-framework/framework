<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

use Trama\Screen\Page\Page;

/**
 * A button that only opens a page of the panel, and sends nothing. It is
 * built with $action->link('Label', CustomerPage::class, id: $id).
 */
final readonly class LinkAction
{
    /**
     * @internal A project builds it with the action factory.
     *
     * @param  class-string<Page>  $pageClass
     * @param  array<array-key, string>  $values  the values of the address of the page, as they were written: each by its name
     */
    public function __construct(
        public string $label,
        public string $pageClass,
        public array $values,
    ) {}
}
