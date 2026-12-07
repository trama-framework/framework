<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * A summary of what an API answered to one call that succeeded. This class
 * is abstract: the answer of a list is a ListAnswer and the one of a single
 * record is a RecordAnswer.
 *
 * It is a summary and nothing more: the body is never kept, and no value of
 * any field of a record is here. What it says of the records is what the
 * contract of the API read, so a contract that reads wrongly shows here.
 */
abstract readonly class ApiAnswer
{
    /**
     * @param  int  $bytes  the size of the body as it arrived, in bytes
     * @param  list<string>  $fields  the names of the fields of a record, as the API writes them
     */
    public function __construct(
        public int $bytes,
        public array $fields,
    ) {}
}
