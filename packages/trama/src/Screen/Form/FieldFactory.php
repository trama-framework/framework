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

    /** A yes or no: a box the person ticks, with its label beside it. */
    public function checkbox(string $name): CheckboxField
    {
        return new CheckboxField($name);
    }

    /** One choice of a short list, every option in sight, a round button each. */
    public function radio(string $name): RadioField
    {
        return new RadioField($name);
    }

    /** A colour the person picks, written in hexadecimal. */
    public function color(string $name): ColorField
    {
        return new ColorField($name);
    }

    /** A number chosen by sliding between a least and a most. */
    public function slider(string $name): SliderField
    {
        return new SliderField($name);
    }

    /** A field that offers one choice from a fixed list. */
    public function select(string $name): SelectField
    {
        return new SelectField($name);
    }
}
