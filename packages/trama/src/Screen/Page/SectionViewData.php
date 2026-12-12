<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;

/**
 * A section of a page, as its view receives it: its title and its blocks.
 *
 * @internal
 */
final readonly class SectionViewData
{
    /**
     * @param  list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|Htmlable>  $blocks  what the gallery drew itself comes drawn
     * @param  bool  $flush  whether its blocks fill its body from edge to edge, with no frame of their own
     * @param  string  $verticalAlignment  where what it holds stands in the height it has left, as the classes of each screen, the empty text at the top
     */
    public function __construct(
        public string $title,
        public array $blocks,
        public bool $flush = false,
        public string $verticalAlignment = '',
    ) {}
}
