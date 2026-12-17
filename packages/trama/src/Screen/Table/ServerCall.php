<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

use Illuminate\Support\HtmlString;

/**
 * Something a view may ask the server to do, such as sorting by a column.
 *
 * A view never writes the attribute by hand. It asks for it, with the method
 * whose name says where the result is written.
 */
final readonly class ServerCall
{
    /** @var list<string> */
    private array $arguments;

    /**
     * @param  ?string  $argument  what the method is called with, or null for a method that takes nothing
     * @param  string  ...$more  what else it is called with, after the first
     */
    public function __construct(
        private string $method,
        ?string $argument = null,
        string ...$more,
    ) {
        $this->arguments = $argument === null ? [] : [$argument, ...array_values($more)];
    }

    /**
     * Written inside a button, or anything else that is clicked.
     */
    public function writeClickAttribute(): HtmlString
    {
        $call = $this->method.'('.implode(', ', array_map(static fn (string $argument): string => json_encode($argument, JSON_THROW_ON_ERROR | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), $this->arguments)).')';

        return new HtmlString('wire:click="'.e($call).'"');
    }
}
