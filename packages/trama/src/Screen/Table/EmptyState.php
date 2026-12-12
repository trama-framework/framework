<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Screen\Part\Title;

/**
 * What a table or a display shows when it has nothing to show: its title,
 * the Title part of every component, with what its style says: an icon above
 * it, a description under it, the size, colour, weight and alignment of its
 * text. An option of a part is reached through the function of that part.
 */
final readonly class EmptyState
{
    /**
     * @internal A table and a display build their empty state with the empty state factory.
     */
    public function __construct(public Title $title) {}
}
