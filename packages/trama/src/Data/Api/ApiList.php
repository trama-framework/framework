<?php

declare(strict_types=1);

namespace Trama\Data\Api;

use Trama\Data\CursorPagination;
use Trama\Data\Pagination;

/**
 * A list as an API contract read it: its records, the pagination, and what
 * the person may do with the list.
 */
final readonly class ApiList
{
    /**
     * @param  list<ApiRecord>  $items
     * @param  Pagination|CursorPagination|null  $pagination  Null when the list is not cut in pages.
     * @param  array<string, bool>  $can
     */
    public function __construct(
        public array $items,
        public Pagination|CursorPagination|null $pagination = null,
        public array $can = [],
    ) {}
}
