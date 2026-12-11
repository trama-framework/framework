<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use LogicException;

/**
 * A field of many lines of text, such as a comment or a description. It
 * shows a number of lines, three by default; the person may pull it taller,
 * and a longer text scrolls inside it.
 *
 * @extends Field<TextAreaFieldViewData>
 */
class TextAreaField extends Field
{
    private ?string $placeholder = null;

    private int $rows = 3;

    /** The text shown inside the field while it is empty. */
    public function placeholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    /** How many lines the field shows before its text scrolls. The default is 3. */
    public function rows(int $rows): static
    {
        if ($rows < 1) {
            throw new LogicException("The text area [{$this->name}] shows at least 1 line, and was given {$rows}.");
        }

        $this->rows = $rows;

        return $this;
    }

    public function view(): string
    {
        return 'trama::fields.textarea';
    }

    public function viewData(FieldViewData $field): TextAreaFieldViewData
    {
        return new TextAreaFieldViewData(field: $field, placeholder: $this->placeholder, rows: $this->rows);
    }
}
