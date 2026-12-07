<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Illuminate\Support\HtmlString;

/**
 * Connects the control of a field to the value of the field: on the server,
 * for a field of a form, or on the page, for a filter of a table, whose
 * value reaches the server only when the filters are applied.
 *
 * A view never writes the attribute by hand. It asks for it, with the method
 * whose name says where the result is written, and the same view serves a
 * form and a filter.
 */
final readonly class FieldBinding
{
    /**
     * @internal It is built by Trama.
     *
     * @param  string  $path  where the value lives: on the server, like "formData.name", or its name among the values the page keeps
     * @param  bool  $onThePage  whether the value is kept by the page, and not by the server
     */
    public function __construct(
        private string $path,
        private bool $onThePage = false,
    ) {}

    /**
     * Written inside an ordinary input, select or textarea.
     */
    public function writeInputAttribute(): HtmlString
    {
        return $this->onThePage
            ? new HtmlString('x-model="values['.e(json_encode($this->path, JSON_THROW_ON_ERROR)).']"')
            : new HtmlString('wire:model="'.e($this->path).'"');
    }

    /**
     * Written inside an Alpine x-data, as the value of a variable.
     */
    public function writeAlpineVariable(): HtmlString
    {
        return $this->onThePage
            ? new HtmlString('$tramaPageValue('.e(json_encode($this->path, JSON_THROW_ON_ERROR)).')')
            : new HtmlString('$wire.$entangle('.e(json_encode($this->path, JSON_THROW_ON_ERROR)).')');
    }
}
