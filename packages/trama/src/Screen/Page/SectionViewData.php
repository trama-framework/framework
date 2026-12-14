<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Trama\Screen\Part\TitleViewData;

/**
 * A section, as its view receives it: its title and its body, a grid with
 * its items in their cells.
 *
 * @internal
 */
final readonly class SectionViewData
{
    /**
     * @param  ?TitleViewData  $title  its title, or null for a section with no head
     * @param  GridViewData  $body  its body: the classes of its columns, of its gap and of the text it passes on, and its items, each in its cell
     * @param  bool  $flush  whether its blocks fill its body from edge to edge, with no frame of their own
     * @param  string  $verticalAlignment  where what it holds stands in the height it has left, as the classes of each screen, the empty text at the top
     */
    public function __construct(
        public ?TitleViewData $title,
        public GridViewData $body,
        public bool $flush = false,
        public string $verticalAlignment = '',
    ) {}
}
