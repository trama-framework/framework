<?php

declare(strict_types=1);

namespace Trama\Data;

use LogicException;

/**
 * The situation a method is called in: the record in focus, its parent, and
 * who is signed in, when somebody is. It always arrives as a parameter.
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
     */
    public function __construct(
        public ?Session $session,
        public ?Model $model = null,
        public ?Model $parentModel = null,
        public array $routeValues = [],
    ) {}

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
