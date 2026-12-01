<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Illuminate\Support\HtmlString;

/**
 * Connects the control of a field to the value of the field on the server.
 *
 * A view never writes the attribute by hand. It asks for it, with the method
 * whose name says where the result is written.
 */
final readonly class FieldBinding
{
    public function __construct(private string $path) {}

    /**
     * Written inside an ordinary input, select or textarea.
     */
    public function writeInputAttribute(): HtmlString
    {
        return new HtmlString('wire:model="'.e($this->path).'"');
    }

    /**
     * Written inside an Alpine x-data, as the value of a variable.
     */
    public function writeAlpineVariable(): HtmlString
    {
        return new HtmlString('$wire.$entangle('.e(json_encode($this->path, JSON_THROW_ON_ERROR)).')');
    }
}
