<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * What the view of a text area receives. A field of Markdown receives it
 * too, with its tabs.
 */
readonly class TextAreaFieldViewData
{
    /**
     * @param  int  $rows  how many lines it shows before its text scrolls
     */
    public function __construct(
        public FieldViewData $field,
        public ?string $placeholder,
        public int $rows,
    ) {}
}
