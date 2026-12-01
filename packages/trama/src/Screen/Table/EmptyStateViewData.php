<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

/**
 * What a table shows when it has no rows.
 */
final readonly class EmptyStateViewData
{
    public function __construct(
        public string $title,
        public ?string $description,
    ) {}
}
