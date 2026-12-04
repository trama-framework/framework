<?php

declare(strict_types=1);

namespace Trama\Data;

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
     */
    public function __construct(
        public ?Session $session,
        public ?Model $model = null,
        public ?Model $parentModel = null,
    ) {}
}
