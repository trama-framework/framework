<?php

declare(strict_types=1);

namespace Trama\Data;

/**
 * The result of one listing: the records, the pagination when the list has
 * pages, and what the person may do with the list as a whole.
 *
 * @template T of Model
 */
final readonly class ModelCollection
{
    /**
     * @param  list<T>  $items
     * @param  Pagination|CursorPagination|null  $pagination  Numbered pages, pages by cursor, or null when the list is not cut in pages. There is no fake single page.
     * @param  array<string, bool>  $permissions  What the API answered in "can" about the list.
     */
    public function __construct(
        public array $items,
        public Pagination|CursorPagination|null $pagination = null,
        private array $permissions = [],
    ) {}

    /**
     * Whether the API said the person may do this to the list, such as "create".
     * What the API did not mention is not allowed.
     */
    public function can(string $operation): bool
    {
        return $this->permissions[$operation] ?? false;
    }
}
