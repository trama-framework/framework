<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Illuminate\Contracts\Support\Htmlable;
use Trama\Screen\Page\ContainerViewData;
use Trama\Screen\Page\GridViewData;
use Trama\Screen\Page\SectionViewData;
use Trama\Screen\Page\TabsViewData;

/**
 * What the view of a display receives: its content as the view of the blocks
 * of a page places it, sections, rows and stacks drawn as a page draws them,
 * and the pieces in them drawn already.
 *
 * @internal
 */
final readonly class DisplayViewData
{
    /**
     * @param  list<GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>  $content
     * @param  ?string  $loading  for the skeleton of a display that loads apart, what a screen reader hears meanwhile; null for a display with its record
     * @param  string  $gap  the classes of the space between what it holds, on each screen; empty for its own
     * @param  string  $verticalAlignment  where what it holds stands in the height it has left, as the classes of each screen, the empty text at the top
     */
    public function __construct(
        public array $content,
        public ?string $loading = null,
        public string $verticalAlignment = '',
        public string $gap = '',
    ) {}
}
