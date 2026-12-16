<?php

declare(strict_types=1);

namespace Trama\Data;

use Closure;
use LogicException;

/**
 * The situation a method is called in: the record in focus, its parent, the
 * values of a form, and who is signed in, when somebody is. It always
 * arrives as a parameter.
 *
 * @template-covariant T of Model
 */
final readonly class DataContext
{
    /**
     * @param  ?Session  $session  Who is signed in, or null on a page that asks for no session.
     * @param  ?T  $model  The record in focus, or null when there is none, as in a list.
     * @param  ?Model  $parentModel  The immediate parent of the record, when it is nested in another one.
     * @param  array<string, string>  $routeValues  The values of the address of the page, by the name of each in its route.
     * @param  ?FormData  $formData  The values of the form, in the method of a submit. Null anywhere else.
     * @param  ?Closure(class-string<Source<Model>>): Source<Model>  $sources  Builds a source for whoever is signed in, where the context hands one: see source().
     */
    public function __construct(
        public ?Session $session,
        public ?Model $model = null,
        public ?Model $parentModel = null,
        public array $routeValues = [],
        public ?FormData $formData = null,
        private ?Closure $sources = null,
    ) {}

    /**
     * A source of the project, built for whoever is signed in: what the
     * method of a submit writes with, $context->source(CustomerSource::class)->update($context).
     * The method says by itself where it writes, and may ask for more than
     * one. It is handed in a method that acts, such as the method of a submit
     * of a form; anywhere else it is refused, and so is a source over an API
     * with nobody signed in.
     *
     * @template S of Source<Model>
     *
     * @param  class-string<S>  $sourceClass
     * @return S
     */
    public function source(string $sourceClass): Source
    {
        if ($this->sources === null) {
            throw new LogicException("\$context->source({$sourceClass}::class) was asked where no source is handed. A context hands a source in a method that acts, such as the method of a submit of a form. A block reads its records by naming its source: record() of a display or of a form, source() of a table.");
        }

        $source = ($this->sources)($sourceClass);

        if (! $source instanceof $sourceClass) {
            throw new LogicException("\$context->source({$sourceClass}::class) was answered a [".$source::class.'].');
        }

        return $source;
    }

    /**
     * The same context with the values of its form changed: what data() of a
     * source writes, to shape what is sent. The function receives this
     * context and answers the values as they leave. With no values of a
     * form, as when a record is deleted, nothing runs.
     *
     * @param  Closure(self<T>): FormData  $formData
     * @return self<T>
     */
    public function formData(Closure $formData): self
    {
        return $this->formData === null ? $this : clone ($this, ['formData' => $formData($this)]);
    }

    /**
     * A value of the address of the page, by its name in the route: the
     * owner of "/repositories/{owner}/{name}". It is what the person asked
     * for, and fetches nothing: a page builds a reference with it, and its
     * title is written with it. A name the route does not have is refused.
     */
    public function route(string $name): string
    {
        if (! array_key_exists($name, $this->routeValues)) {
            $known = $this->routeValues === [] ? 'none' : implode(', ', array_keys($this->routeValues));

            throw new LogicException("The address of the page has no value named [{$name}]. Its route names: {$known}. Write the name as the route of the page writes it between braces.");
        }

        return $this->routeValues[$name];
    }
}
