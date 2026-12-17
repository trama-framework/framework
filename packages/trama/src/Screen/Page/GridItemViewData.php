<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;

/**
 * One item of a grid, in its cell: how many columns it takes and where it
 * begins at each width, and what it holds.
 *
 * @internal
 */
final readonly class GridItemViewData
{
    public function __construct(
        public string $classes,
        public string $style,
        public BlockViewData|GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable $content,
    ) {}
}
