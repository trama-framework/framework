<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;
use Trama\Screen\Part\TitleViewData;

/**
 * A section of a page, as its view receives it: its title and its blocks.
 *
 * @internal
 */
final readonly class SectionViewData
{
    /**
     * @param  ?TitleViewData  $title  its title, or null for a section with no head
     * @param  list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|Htmlable>  $blocks  what the gallery drew itself comes drawn
     * @param  bool  $flush  whether its blocks fill its body from edge to edge, with no frame of their own
     * @param  string  $gap  the classes of what it holds: the space between, and the size, colour, weight and alignment of its text, which it inherits, on each screen; empty for its own
     * @param  string  $verticalAlignment  where what it holds stands in the height it has left, as the classes of each screen, the empty text at the top
     */
    public function __construct(
        public ?TitleViewData $title,
        public array $blocks,
        public bool $flush = false,
        public string $verticalAlignment = '',
        public string $gap = '',
    ) {}
}
