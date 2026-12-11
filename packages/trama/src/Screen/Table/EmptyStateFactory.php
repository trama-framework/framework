<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * Builds what a table shows when it has no records, and what a display shows
 * when its record is not there.
 */
final readonly class EmptyStateFactory
{
    /**
     * An empty state with its main sentence. A description and an icon are
     * added to what this returns.
     */
    public function title(string $title): EmptyState
    {
        return new EmptyState($title);
    }
}
