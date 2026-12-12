<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Trama\ConfigCheck;
use Trama\Data\SortDirection;

/**
 * The choices about what a table puts in the call to its source: the size of
 * a page, and the order the list starts in.
 */
final class TableRequestConfig
{
    private int $pageSize = 25;

    /** @var ?array{string, SortDirection} */
    private ?array $sortBy = null;

    /** How many records a page has. The source is asked for pages of this size. The default is 25. */
    public function pageSize(int $records): static
    {
        $this->pageSize = ConfigCheck::atLeast($records, 1, 'A page of a table has', 'record');

        return $this;
    }

    /**
     * The order the list starts in, until the person sorts by a column: a
     * field of the model and its direction. It wins over the order its
     * source says. With none, the list is in the order of its source, or of
     * its API.
     */
    public function sortBy(string $field, SortDirection $direction = SortDirection::Ascending): static
    {
        $this->sortBy = [ConfigCheck::named($field, 'The field a table is sorted by has'), $direction];

        return $this;
    }

    /** How many records a page has. */
    public function resolvedPageSize(): int
    {
        return $this->pageSize;
    }

    /**
     * The field and the direction the list starts in, or null for the order
     * of its source.
     *
     * @return ?array{string, SortDirection}
     */
    public function resolvedSortBy(): ?array
    {
        return $this->sortBy;
    }
}
