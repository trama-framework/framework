<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Support\HtmlString;
use Trama\Screen\Size;

/**
 * What a table shows when it has no rows.
 */
final readonly class EmptyStateViewData
{
    /**
     * @param  ?HtmlString  $icon  the icon, already drawn, or null when there is none
     * @param  ?ServerCall  $clear  what a button under the title asks of the server, for a list that is empty because of its filters, or null when there is no such button
     * @param  string  $clearLabel  what that button says
     * @param  string  $titleClasses  the classes of the text of its title: its size, colour, weight and alignment, on each screen
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public ?HtmlString $icon = null,
        public ?ServerCall $clear = null,
        public string $clearLabel = '',
        public string $titleClasses = '',
    ) {}

    /** What the view receives for an empty state: its title, the description and the icon its style says, and the classes of its text. */
    public static function of(EmptyState $state): self
    {
        $style = $state->title->style;

        return new self(
            title: $state->title->text,
            description: $style->description,
            icon: $style->icon === null ? null : new HtmlString($style->icon->html(Size::Large)),
            titleClasses: $style->textClasses(),
        );
    }
}
