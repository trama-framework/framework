<?php

declare(strict_types=1);

namespace Trama\Data;

/**
 * The pagination of a listing in numbered pages, as the API reported it:
 * it knows how many records and pages there are, so any page can be asked for.
 *
 * A list whose API only says where the next page is has a CursorPagination.
 * A collection that was not paginated has no pagination at all.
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
