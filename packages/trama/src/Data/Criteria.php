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
     * @param  int  $page  Starts at 1. For a list in numbered pages.
     * @param  ?string  $cursor  The cursor of the page to read, as a CursorPagination gave it. Null for the first page. For a list paginated by cursor.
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
        public ?string $cursor = null,
    ) {}

    /**
     * The value of a filter, or null when it is blank: not given, null, or
     * an empty text.
     */
    public function filter(string $name): string|int|float|bool|null
    {
        $value = $this->filters[$name] ?? null;

        return $value === '' ? null : $value;
    }

    /**
     * The same criteria with other filters: the order, the page, the cursor,
     * the size and the parent as they were. For a source that turns the
     * filters of a table into the ones its API reads.
     *
     * @param  array<string, scalar|null>  $filters
     */
    public function withFilters(array $filters): self
    {
        return clone ($this, ['filters' => $filters]);
    }
}
