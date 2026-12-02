<?php

declare(strict_types=1);

namespace Trama\Data;

/**
 * What a list is asking for: which records, in which order, which page.
 */
final readonly class Criteria
{
    /**
     * @param  array<string, scalar|null>  $filters  A name and a value. A search in free text is a filter like any other.
     * @param  ?string  $orderBy  The attribute to sort by, or null for the order of the API.
     * @param  int  $page  Starts at 1.
     * @param  ?int  $pageSize  How many records in a page, or null for what the API gives.
     * @param  ?Model  $parentModel  The parent, when the records are nested in another one.
     */
    public function __construct(
        public array $filters = [],
        public ?string $orderBy = null,
        public SortDirection $orderDir = SortDirection::Ascending,
        public int $page = 1,
        public ?int $pageSize = null,
        public ?Model $parentModel = null,
    ) {}
}
