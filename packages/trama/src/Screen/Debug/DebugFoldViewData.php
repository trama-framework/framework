<?php

declare(strict_types=1);

namespace Trama\Screen\Debug;

/**
 * A cell of a row of the debug panel that folds: what it says in sight, and
 * the lines under it, shown when it is asked for.
 *
 * @internal
 */
final readonly class DebugFoldViewData
{
    /**
     * @param  string  $label  what the cell says while it is folded
     * @param  list<string>  $lines  what it shows unfolded. With none, the cell says its label only
     */
    public function __construct(
        public string $label,
        public array $lines = [],
    ) {}
}
