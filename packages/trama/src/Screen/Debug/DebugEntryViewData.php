<?php

declare(strict_types=1);

namespace Trama\Screen\Debug;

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
     * @param  list<DebugEntryViewData>  $ledHere  the redirects that led to this page, oldest first
     */
    public function __construct(
        public string $title,
        public string $summary,
        public array $facts,
        public array $tables,
        public array $ledHere,
    ) {}
}
