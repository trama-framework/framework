<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Contracts\Support\Htmlable;

/**
 * What the view of the cell of a raw column receives: the pieces, drawn, or
 * null for a cell with none, drawn as a short dash.
 *
 * @internal
 */
final readonly class RawCellViewData
{
    public function __construct(
        public ?Htmlable $pieces,
        public bool $wraps = false,
    ) {}
}
