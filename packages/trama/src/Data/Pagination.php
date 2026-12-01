<?php

declare(strict_types=1);

namespace Trama\Data;

/**
 * The pagination of one listing, as the API reported it.
 *
 * A collection that was not paginated has no Pagination at all.
 */
final readonly class Pagination
{
    public function __construct(
        public int $total,
        public int $page,
        public int $pageSize,
        public int $totalPages,
    ) {}
}
