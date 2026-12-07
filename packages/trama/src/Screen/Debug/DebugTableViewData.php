<?php

declare(strict_types=1);

namespace Trama\Screen\Debug;

/**
 * A part of the debug panel, which folds: the headers of the request, the
 * blocks of the page, the middleware, the calls to an API, or the lines of
 * the log.
 *
 * @internal
 */
final readonly class DebugTableViewData
{
    /**
     * @param  list<string>  $headings
     * @param  list<DebugRowViewData>  $rows
     * @param  string  $empty  what is written when there are no rows
     * @param  bool  $open  whether it starts open
     */
    public function __construct(
        public string $title,
        public array $headings,
        public array $rows,
        public string $empty,
        public bool $open = true,
    ) {}
}
