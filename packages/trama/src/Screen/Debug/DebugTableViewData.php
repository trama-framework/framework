<?php

declare(strict_types=1);

namespace Trama\Screen\Debug;

/**
 * A table of the debug panel: the middleware, the calls to an API, or the
 * lines of the log.
 *
 * @internal
 */
final readonly class DebugTableViewData
{
    /**
     * @param  list<string>  $headings
     * @param  list<DebugRowViewData>  $rows
     * @param  string  $empty  what is written when there are no rows
     */
    public function __construct(
        public string $title,
        public array $headings,
        public array $rows,
        public string $empty,
    ) {}
}
