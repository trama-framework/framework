<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;

/**
 * What the view of the blocks of a page receives for a row or a stack: the
 * classes of its box, and what it holds, side by side or one under the
 * other, with no box of their own.
 *
 * @internal
 */
final readonly class ContainerViewData
{
    /**
     * @param  string  $classes  a row or a stack on each screen, its alignments and its gap
     * @param  list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>  $items
     */
    public function __construct(
        public string $classes,
        public array $items,
    ) {}
}
