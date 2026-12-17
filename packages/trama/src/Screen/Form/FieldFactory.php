<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Trama\Screen\Block\Tab;
use Trama\Screen\Block\TabsBlock;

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

    /**
     * A text written in Markdown: a text area in the tab Write, and in the
     * tab Preview the text as the panel will show it, drawn by the server.
     * What is sent is the text as written.
     */
    public function markdown(string $name): MarkdownField
    {
        return new MarkdownField($name);
    }

    /**
     * Tabs among the fields: the fields of each tab shown one tab at a time,
     * the first open, the others chosen by their labels. Every field of every
     * tab is of the form, and is sent with it. After an answer that marked a
     * field, the tab that holds the first one marked is open.
     *
     * @param  list<mixed>  $tabs  built with tab()
     */
    public function tabs(array $tabs): TabsBlock
    {
        return new TabsBlock($tabs);
    }

    /**
     * One tab of tabs(): its label, and its fields, at least one.
     *
     * @param  list<mixed>  $fields
     */
    public function tab(string $label, array $fields): Tab
    {
        return new Tab($label, $fields);
    }
}
