<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * A summary of one record an API answered: the names of its fields and what
 * the person may do with it, as the contract of the API read them.
 */
final readonly class RecordAnswer extends ApiAnswer
{
    /**
     * @param  int  $bytes  the size of the body as it arrived, in bytes
     * @param  list<string>  $fields  the names of the fields of the record, as the API writes them
     * @param  array<string, bool>  $can  what the person may do with the record, by the name of each thing
     */
    public function __construct(
        int $bytes,
        array $fields,
        public array $can,
    ) {
        parent::__construct($bytes, $fields);
    }
}
