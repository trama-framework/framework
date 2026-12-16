<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Illuminate\Http\Request;
use LogicException;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Data\Source;
use Trama\Instantiator;
use Trama\Screen\Block\RecordReference;
use Trama\Screen\Form\SelectField;
use Trama\Screen\Form\SourceOptions;
use Trama\Screen\Http\PerRequest;

/**
 * The sources of the gallery, which ask no API: the gallery has none, and
 * nobody has to be signed in for them. What a panel reads through them, the
 * gallery reads the same way: the options of a select, and the record of a
 * reference, each read once in a request.
 *
 * @internal
 */
final readonly class GallerySources
{
    public function __construct(
        private Instantiator $instantiator,
        private SourceOptions $options,
    ) {}

    /**
     * A source of the gallery, built for nobody signed in.
     *
     * @param  class-string  $class
     * @return Source<Model>
     */
    public function of(string $class): Source
    {
        $source = $this->instantiator->makeKnowing($class, null);

        if (! $source instanceof Source) {
            throw new LogicException("The gallery names [{$class}], which is not a source.");
        }

        return $source;
    }

    /**
     * The context every source of the gallery is asked with: nobody signed
     * in, and an address with no value, since the address of the gallery
     * names the story and no page of a panel.
     *
     * @param  ?Model  $parentModel  the record the rows of a table are of
     * @return DataContext<Model>
     */
    public function context(?Model $parentModel = null): DataContext
    {
        return new DataContext(null, parentModel: $parentModel);
    }

    /**
     * Reads the options of a select whose options come from a source.
     *
     * @param  Request  $request  the request what was read is kept with
     */
    public function readOptions(SelectField $select, Request $request): void
    {
        $from = $select->optionsSource();

        if ($from !== null) {
            $this->options->read($select, $this->of($from->sourceClass), $this->context(), 'gallery', $request);
        }
    }

    /** The record of a reference, read once in this request for every block of it in the story. */
    public function record(RecordReference $reference, Request $request): Model
    {
        /** @var Model */
        return PerRequest::once($request, $reference->readOnce(), fn (): Model => $reference->recordIn($this->of($reference->sourceClass), $this->context()));
    }
}
