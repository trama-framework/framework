<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;

/**
 * Columns of a page, as its view receives them: the grid template that
 * gives each its proportion, and what each column holds.
 *
 * @internal
 */
final readonly class ColumnsViewData
{
    /**
     * @param  string  $template  the columns of the grid on a wide screen ("minmax(0, 2fr) minmax(0, 1fr)")
     * @param  list<BlockViewData|ColumnsViewData|SectionViewData|Htmlable>  $blocks  one a column; what the gallery drew itself comes drawn
     * @param  bool  $stretch  whether each column takes the height of the tallest of its row
     */
    public function __construct(
        public string $template,
        public array $blocks,
        public bool $stretch = false,
    ) {}
}
