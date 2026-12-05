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
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public ?HtmlString $icon = null,
    ) {}
}
