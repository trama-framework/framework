<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * Builds the fields of a form.
 */
final readonly class FieldFactory
{
    /** A field of one line of text. */
    public function text(string $name): TextField
    {
        return new TextField($name);
    }

    /** A field that offers one choice from a fixed list. */
    public function select(string $name): SelectField
    {
        return new SelectField($name);
    }
}
