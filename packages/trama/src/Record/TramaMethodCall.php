<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * A method of a block that Trama itself defines, as it was called, such as
 * the one that changes the page of a table: its name and its arguments.
 */
final readonly class TramaMethodCall extends BlockCall
{
    /**
     * @param  string  $method  the name of the method that was called
     * @param  list<string>  $arguments  each argument as text, the way JSON writes it, cut at 200 characters
     */
    public function __construct(
        string $method,
        public array $arguments,
    ) {
        parent::__construct($method);
    }
}
