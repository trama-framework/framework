<?php

declare(strict_types=1);

namespace Trama\Data;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Client\Factory;
use LogicException;
use Trama\Data\Api\Apis;
use Trama\Instantiator;
use Trama\Record\Recording;

/**
 * Builds a source for one person. Who is signed in is handed over by whoever
 * asks, and reaches the source from here: it is never looked for in the
 * request or in the container.
 *
 * @internal
 */
final readonly class Sources
{
    public function __construct(
        private Instantiator $instantiator,
        private Factory $http,
        private Translator $translator,
    ) {}

    /**
     * @param  class-string  $class
     * @param  Recording  $recording  the record of the request the source works for: its calls to an API are noted there
     * @return Source<Model>
     */
    public function of(string $class, Session $session, Recording $recording): Source
    {
        if (! is_subclass_of($class, Source::class)) {
            throw new LogicException("[{$class}] is not a source. A source extends ApiSource, or Source when its records do not come from an API.");
        }

        // A choice a source still writes as a method of its own is never left to silence: Trama would not call it.
        if (is_subclass_of($class, ApiSource::class) && method_exists($class, 'autoConvertToSnakeCase')) {
            throw new LogicException("The source [{$class}] has autoConvertToSnakeCase(), which Trama no longer calls. Write the choice in config(ApiConfig \$config): \$config->model->withoutSnakeCase(), when the API uses the names of the model.");
        }

        return $this->instantiator->makeFor(
            $class,
            new Apis($this->instantiator, $this->http, $this->translator, $session, $recording, $class),
        );
    }
}
