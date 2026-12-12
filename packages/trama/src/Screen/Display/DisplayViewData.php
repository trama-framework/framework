<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Illuminate\Contracts\Support\Htmlable;
use Trama\Screen\Page\ContainerViewData;
use Trama\Screen\Page\GridViewData;
use Trama\Screen\Page\SectionViewData;

/**
 * What the view of a display receives: its content as the view of the blocks
 * of a page places it, columns and sections drawn as a page draws them, and
 * the values in them drawn already.
 *
 * @internal
 */
final readonly class DisplayViewData
{
    /**
     * @param  list<GridViewData|SectionViewData|ContainerViewData|Htmlable>  $content
     * @param  bool  $framed  whether the display draws a frame of its own; one that holds a section has none, its sections are its cards
     * @param  ?string  $loading  for the skeleton of a display that loads apart, what a screen reader hears meanwhile; null for a display with its record
     * @param  string  $gap  the classes of the space between what it holds, on each screen; empty for its own
     * @param  string  $verticalAlignment  where what it holds stands in the height it has left, as the classes of each screen, the empty text at the top
     */
    public function __construct(
        public array $content,
        public bool $framed = true,
        public ?string $loading = null,
        public string $verticalAlignment = '',
        public string $gap = '',
    ) {}
}
