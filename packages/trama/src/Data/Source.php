<?php

declare(strict_types=1);

namespace Trama\Data;

/**
 * Where the records of one kind come from. A screen asks a source and never
 * knows what is behind it.
 *
 * A source over an API extends ApiSource, which has every operation ready.
 * This class is extended directly only when the records come from somewhere
 * that is not an API, and then the operations are written by hand: the two
 * that read always, and of the three that write, the ones a screen uses.
 *
 * @template T of Model
 */
abstract class Source
{
    /**
     * A page of records, filtered and sorted as the criteria ask. The context
     * is the one of the page or of the block that asks: who is signed in, the
     * values of the address, and the parent when the records are nested.
     *
     * @param  DataContext<Model>  $context
     * @return ModelCollection<T>
     */
    abstract public function list(DataContext $context, Criteria $criteria): ModelCollection;

    /**
     * One record. The context is the one of the page or of the block that
     * asks, and carries the parent, when the record is nested.
     *
     * @param  DataContext<Model>  $context
     * @return T
     */
    abstract public function find(DataContext $context, string $id, Criteria $criteria): Model;

    /**
     * Creates a record from the values of a form, $context->formData, and
     * answers it as it was created. A source that does not write it refuses,
     * saying so.
     *
     * @param  DataContext<Model>  $context  the context of the method that writes: the values of its form, who is signed in
     * @return T
     */
    public function create(DataContext $context): Model
    {
        throw SourceException::doesNotWrite(static::class, 'create');
    }

    /**
     * Changes the record in focus, $context->model, with the values of a
     * form, $context->formData, and answers it as it is now. A source that
     * does not write it refuses, saying so.
     *
     * @param  DataContext<Model>  $context  the context of the method that writes: the record, the values of its form, who is signed in
     * @return T
     */
    public function update(DataContext $context): Model
    {
        throw SourceException::doesNotWrite(static::class, 'update');
    }

    /**
     * Deletes the record in focus, $context->model. A source that does not
     * write it refuses, saying so.
     *
     * @param  DataContext<Model>  $context  the context of the method that writes: the record, who is signed in
     */
    public function delete(DataContext $context): void
    {
        throw SourceException::doesNotWrite(static::class, 'delete');
    }
}
