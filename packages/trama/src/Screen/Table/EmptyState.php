<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\Screen\Part\HasIcon;
use Trama\Screen\Part\IconPart;

/**
 * What a table shows when it has no records: a title, and optionally a line
 * of description and an icon.
 */
final class EmptyState
{
    use HasIcon;

    /** @internal */
    public private(set) ?string $description = null;

    /** @internal */
    public private(set) ?IconPart $icon = null;

    /**
     * @internal A table builds its empty state with the empty state factory.
     */
    public function __construct(public readonly string $title) {}

    /**
     * One supporting line, under the title.
     */
    public function description(string $description): static
    {
        return clone ($this, ['description' => $description]);
    }
}
