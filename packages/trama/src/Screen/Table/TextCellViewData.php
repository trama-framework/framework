<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Contracts\Support\Htmlable;

/**
 * What the view of one cell of a text column receives.
 */
final readonly class TextCellViewData
{
    /**
     * @param  string  $classes  the classes of the text: whether it breaks in lines, its colour, on each screen
     * @param  ?Htmlable  $content  what is drawn in the place of the text, drawn already: its badge, or the short dash of a missing one; null for the text
     */
    public function __construct(
        public string $text,
        public string $classes = '',
        public ?Htmlable $content = null,
    ) {}

}
