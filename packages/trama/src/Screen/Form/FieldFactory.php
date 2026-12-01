<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * Builds the fields of a form.
 */
final readonly class FieldFactory
{
    public function text(string $name): TextField
    {
        return new TextField($name);
    }

    public function select(string $name): SelectField
    {
        return new SelectField($name);
    }
}
