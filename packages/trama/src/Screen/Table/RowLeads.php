<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * Where a click on a row leads: the address of the page it opens, and, for a
 * page opened over the list, what the server signed for it. A plain click
 * opens it over the list; a new tab opens the page.
 *
 * @internal
 */
final readonly class RowLeads
{
    /**
     * @param  ?string  $over  the signed text that opens the page over the list, or null for a row that opens the page
     */
    public function __construct(
        public string $href,
        public ?string $over = null,
    ) {}
}
