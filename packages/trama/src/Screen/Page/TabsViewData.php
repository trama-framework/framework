<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;

/**
 * What the view of tabs receives: the id its tabs and its panels are named
 * by, the tab that is open, and each tab with its label and what it holds,
 * placed as a page places it.
 *
 * @internal
 */
final readonly class TabsViewData
{
    /**
     * @param  string  $id  what the ids of its tabs and of its panels start with, one of its own on the page
     * @param  list<string>  $labels  the label of each tab, in order
     * @param  list<list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>>  $contents  what each tab holds, in the order of the labels
     * @param  int  $open  the tab open when it is drawn
     * @param  ?string  $key  where the tabs are drawn again by Livewire, what makes it draw them anew, open on $open: it changes when they have to open another tab
     * @param  string  $classes  more classes of its box, for the place it stands in
     */
    public function __construct(
        public string $id,
        public array $labels,
        public array $contents,
        public int $open = 0,
        public ?string $key = null,
        public string $classes = '',
    ) {}

    /**
     * Tabs with an id of their own: no two tabs of a page, drawn in one
     * request or in two, share it.
     *
     * @param  list<string>  $labels
     * @param  list<list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>>  $contents
     */
    public static function of(array $labels, array $contents, int $open = 0, ?string $key = null, string $classes = ''): self
    {
        return new self('trama-tabs-'.bin2hex(random_bytes(6)), $labels, $contents, $open, $key, $classes);
    }
}
