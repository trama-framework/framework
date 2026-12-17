<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use LogicException;

/**
 * One tab of tabs: its label, which is what is pressed to open it, and what
 * it holds, one under the other. It stands only inside tabs. It is built
 * with tab() of the factory of its place, or of the fields of a form.
 */
final readonly class Tab
{
    /**
     * @internal A project builds a tab with tab() of the factory of its place.
     *
     * @param  list<mixed>  $items  at least one: blocks and pieces on a page, pieces in a display and in a cell, fields in a form
     */
    public function __construct(
        public string $label,
        public array $items,
    ) {
        if (trim($label) === '') {
            throw new LogicException("A tab has an empty label. Its label is what is pressed to open it: tab('Summary', [...]).");
        }
    }
}
