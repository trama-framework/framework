<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * The pagination of a table, as its view receives it. Numbered pages have an
 * overview and one item for each page shown. Pages by cursor have neither:
 * only where the previous and the next pages are.
 *
 * @internal
 */
final readonly class PaginationViewData
{
    /**
     * @param  string  $label  the name of the navigation, for whoever does not see it
     * @param  ?string  $overview  "Showing 26 to 50 of 64 results", or null when nobody counted
     * @param  ?ServerCall  $previous  what leads to the previous page, or null when there is none
     * @param  ?ServerCall  $next  what leads to the next page, or null when there is none
     * @param  list<PaginationItemViewData>  $items  the numbered pages, or none for pages by cursor
     */
    public function __construct(
        public string $label,
        public ?string $overview,
        public string $previousLabel,
        public ?ServerCall $previous,
        public string $nextLabel,
        public ?ServerCall $next,
        public array $items,
    ) {}
}
