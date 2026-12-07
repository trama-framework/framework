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
     * @param  string  $tone  "good", "bad", "sent", "muted" or "" for none
     * @param  list<DebugFoldViewData>  $folds  the cells after those, each folded until it is asked for
     */
    public function __construct(
        public array $cells,
        public string $tone = '',
        public array $folds = [],
    ) {}
}
