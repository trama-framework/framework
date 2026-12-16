<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Data\Criteria;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\Source;

/**
 * A reference to one record: the source that finds it and its id. Writing it
 * calls nothing. Every block that uses the same reference, a display with
 * record() and a table with parent(), loads with the others in one request
 * when the first of them is seen, and the record is read once for all.
 */
final readonly class RecordReference
{
    /**
     * @internal A project writes a reference with the block factory: $block->record(SourceClass::class, $id).
     *
     * @param  class-string<Source<covariant Model>>  $sourceClass
     * @param  bool  $shared  whether it was written with the block factory, to be shared; a display that names its record itself has one of its own
     */
    public function __construct(
        public string $sourceClass,
        public string $id,
        public bool $shared = true,
    ) {}

    /**
     * What names the reference on the page and in the browser: the same for
     * every block that uses it, and nothing of the record.
     *
     * @internal
     */
    public function key(): string
    {
        return 'r'.substr(hash('sha256', $this->sourceClass.'|'.$this->id), 0, 16);
    }

    /**
     * What a request keeps the record under, once read: every block of the
     * reference reads it once, and a failure is kept too.
     *
     * @internal
     */
    public function readOnce(): string
    {
        return 'reference.'.$this->key();
    }

    /**
     * The record, as its source finds it for whoever asks.
     *
     * @internal
     *
     * @param  Source<Model>  $source
     * @param  DataContext<Model>  $context  the context of the page or of the block that asks
     */
    public function recordIn(Source $source, DataContext $context): Model
    {
        return $source->find($context, $this->id, new Criteria);
    }
}
