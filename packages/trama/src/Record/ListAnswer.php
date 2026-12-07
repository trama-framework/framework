<?php

declare(strict_types=1);

namespace Trama\Record;

use Trama\Data\CursorPagination;
use Trama\Data\Pagination;

/**
 * A summary of a list an API answered: how many records came, how the list
 * is cut in pages and what the person may do with it, as the contract of the
 * API read them.
 */
final readonly class ListAnswer extends ApiAnswer
{
    /**
     * @param  int  $bytes  the size of the body as it arrived, in bytes
     * @param  list<string>  $fields  the names of the fields of the first record, as the API writes them. None for an empty list
     * @param  int  $records  how many records the answer had
     * @param  Pagination|CursorPagination|null  $pagination  how the list is cut in pages, or null when it is not
     * @param  array<string, bool>  $can  what the person may do with the list, by the name of each thing
     */
    public function __construct(
        int $bytes,
        array $fields,
        public int $records,
        public Pagination|CursorPagination|null $pagination,
        public array $can,
    ) {
        parent::__construct($bytes, $fields);
    }
}
