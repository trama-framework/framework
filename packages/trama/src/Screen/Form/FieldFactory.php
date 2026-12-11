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

    /** A field of many lines of text, such as a comment. */
    public function textarea(string $name): TextAreaField
    {
        return new TextAreaField($name);
    }

    /** A field that offers one choice from a fixed list. */
    public function select(string $name): SelectField
    {
        return new SelectField($name);
    }
}
