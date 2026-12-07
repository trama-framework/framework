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
    /**
     * @param  ?string  $argument  what the method is called with, or null for a method that takes nothing
     */
    public function __construct(
        private string $method,
        private ?string $argument = null,
    ) {}

    /**
     * Written inside a button, or anything else that is clicked.
     */
    public function writeClickAttribute(): HtmlString
    {
        $call = $this->method.'('.($this->argument === null ? '' : json_encode($this->argument, JSON_THROW_ON_ERROR | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)).')';

        return new HtmlString('wire:click="'.e($call).'"');
    }
}
