<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Support\HtmlString;

/**
 * One item of the numbered pages of a table: a page, or the gap between two
 * pages that are not next to each other.
 *
 * @internal
 */
final readonly class PaginationItemViewData
{
    /**
     * @param  string  $label  the number of the page, or the mark of a gap
     * @param  ?string  $description  what the item does, for whoever does not see it, or null for a gap
     * @param  ?ServerCall  $goTo  what leads to that page, or null for a gap
     * @param  bool  $current  whether it is the page being shown
     */
    public function __construct(
        public string $label,
        public ?string $description,
        public ?ServerCall $goTo,
        public bool $current,
    ) {}

    /**
     * Written inside the button of the item: what it does and what it is
     * called, or, for a gap, that it does nothing.
     */
    public function writeButtonAttributes(): HtmlString
    {
        if ($this->goTo === null) {
            return new HtmlString('disabled aria-hidden="true"');
        }

        return new HtmlString(
            'aria-label="'.e($this->description ?? $this->label).'" '
            .($this->current ? 'aria-current="page" ' : '')
            .$this->goTo->writeClickAttribute()->toHtml(),
        );
    }
}
