<?php

declare(strict_types=1);

namespace Trama\Screen\Debug;

use Illuminate\Support\HtmlString;

/**
 * One request in the debug panel, as texts ready to be written: the opening
 * of a page, the update of a block, or a redirect that led to the page.
 *
 * @internal
 */
final readonly class DebugEntryViewData
{
    /**
     * @param  array<string, string>  $facts  each fact of the request, by its label
     * @param  list<DebugTableViewData>  $tables
     * @param  list<DebugEntryViewData>  $ledHere  the redirects that led to this page, the newest first, as they are drawn under it
     * @param  bool  $open  whether it is born unfolded: only an entry with a problem is
     * @param  string  $problem  what went wrong, in words, for the mark on its title, or "" when nothing did
     * @param  ?HtmlString  $problemIcon  the icon of that mark, or null when nothing went wrong
     */
    public function __construct(
        public string $title,
        public string $summary,
        public array $facts,
        public array $tables,
        public array $ledHere,
        public bool $open,
        public string $problem = '',
        public ?HtmlString $problemIcon = null,
    ) {}
}
