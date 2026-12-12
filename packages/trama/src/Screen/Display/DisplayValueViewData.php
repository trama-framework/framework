<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Illuminate\Contracts\Support\Htmlable;

/**
 * What the view of pieces with their labels receives for one of them.
 *
 * @internal
 */
final readonly class DisplayValueViewData
{
    /**
     * @param  Htmlable  $label  its label, its icon and its text, escaped
     * @param  string  $labelClasses  the classes of the label: its size, colour, weight, alignment, and whether it is seen
     * @param  string  $below  the classes of whether the label stands under the piece, on each screen; empty for above it
     * @param  string  $classes  the classes of what the piece draws: its size, colour and weight
     * @param  Htmlable  $content  what the piece draws, drawn already
     */
    public function __construct(
        public Htmlable $label,
        public string $labelClasses,
        public string $below,
        public string $classes,
        public Htmlable $content,
    ) {}
}
