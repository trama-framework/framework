<?php

declare(strict_types=1);

namespace Trama\Screen\NextStep;

use Trama\Screen\Page\Page;

/**
 * The next step that opens a page of the panel in a modal, over the page
 * that is there, with the values of its address. It is built with
 * $nextStep->openInModal().
 */
final readonly class OpenInModal extends NextStep
{
    /**
     * @internal A project builds a step with the factory of next steps.
     *
     * @param  class-string<Page>  $pageClass
     * @param  array<array-key, string>  $values  the values of the address of the page, as they were written: each by its name
     */
    public function __construct(
        public string $pageClass,
        public array $values,
    ) {
        parent::__construct();
    }
}
