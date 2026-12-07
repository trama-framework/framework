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
     * @param  list<string>  $folded  lines written in one more cell, folded until they are asked for. With none, that cell says its label only
     * @param  string  $foldedLabel  what that cell says while it is folded, or "" for a row with no such cell
     */
    public function __construct(
        public array $cells,
        public string $tone = '',
        public array $folded = [],
        public string $foldedLabel = '',
    ) {}
}
