<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Support\HtmlString;

/**
 * What a table shows when it has no rows.
 */
final readonly class EmptyStateViewData
{
    /**
     * @param  ?HtmlString  $icon  the icon, already drawn, or null when there is none
     * @param  ?ServerCall  $clear  what a button under the title asks of the server, for a list that is empty because of its filters, or null when there is no such button
     * @param  string  $clearLabel  what that button says
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public ?HtmlString $icon = null,
        public ?ServerCall $clear = null,
        public string $clearLabel = '',
    ) {}
}
