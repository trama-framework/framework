<?php

declare(strict_types=1);

namespace Trama\Data;

/**
 * Where the records of one kind come from. A screen asks a source and never
 * knows what is behind it.
 *
 * A source over an API extends ApiSource, which has both operations ready.
 * This class is extended directly only when the records come from somewhere
 * that is not an API, and then both operations are written by hand.
 *
 * @template T of Model
 */
abstract class Source
{
    /**
     * A page of records, filtered and sorted as the criteria ask.
     *
     * @return ModelCollection<T>
     */
    abstract public function list(Criteria $criteria): ModelCollection;

    /**
     * One record. The criteria carry the parent, when the record is nested.
     *
     * @return T
     */
    abstract public function find(string $id, Criteria $criteria): Model;
}
