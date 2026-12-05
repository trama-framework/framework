<?php

declare(strict_types=1);

namespace Trama\Screen\Debug;

/**
 * A row of a table of the debug panel.
 *
 * @internal
 */
final readonly class DebugRowViewData
{
    /**
     * @param  list<string>  $cells
     * @param  string  $tone  "good", "bad", "muted" or "" for none
     */
    public function __construct(
        public array $cells,
        public string $tone = '',
    ) {}
}
