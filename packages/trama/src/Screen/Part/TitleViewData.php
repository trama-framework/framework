<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

/**
 * What the view of a head receives for a title: its text, its icon drawn,
 * and its description.
 *
 * @internal
 */
final readonly class TitleViewData
{
    /**
     * @param  string  $icon  the icon drawn, or the empty text
     * @param  string  $classes  the classes of its text: its size, colour, weight and alignment, on each screen
     */
    public function __construct(
        public string $text,
        public string $icon = '',
        public ?string $description = null,
        public string $classes = '',
    ) {}
}
