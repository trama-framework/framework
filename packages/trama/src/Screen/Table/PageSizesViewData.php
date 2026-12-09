<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * The sizes of a page the person may choose, as the table hands them to its
 * renderer: the select at its foot.
 *
 * @internal
 */
final readonly class PageSizesViewData
{
    /**
     * @param  list<int>  $sizes  from the smallest
     * @param  int  $current  the size of the page shown
     * @param  string  $method  the method of the server that changes the size, called with the one chosen
     * @param  string  $id  the id of the select: one of its own on a page with several tables
     */
    public function __construct(
        public array $sizes,
        public int $current,
        public string $method,
        public string $id,
    ) {}
}
