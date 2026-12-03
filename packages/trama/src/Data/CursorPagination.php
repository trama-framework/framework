<?php

declare(strict_types=1);

namespace Trama\Data;

/**
 * The pagination of a listing whose API does not count: it says where the
 * next and the previous pages are, and nothing about how many there are.
 *
 * A cursor is text that only the API understands. It goes back to the API
 * as it came, in the cursor of a Criteria.
 */
final readonly class CursorPagination
{
    /**
     * @param  ?string  $next  The cursor of the next page, or null on the last one.
     * @param  ?string  $previous  The cursor of the previous page, or null when the API does not go back or this is the first one.
     * @param  ?int  $pageSize  How many records a page has, or null when the API does not say.
     */
    public function __construct(
        public ?string $next,
        public ?string $previous = null,
        public ?int $pageSize = null,
    ) {}
}
