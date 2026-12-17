<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Trama\Screen\Page\TabsViewData;

/**
 * What the view of a field of Markdown receives: the field, and its tabs,
 * Write with its text area and Preview, drawn already.
 */
final readonly class MarkdownFieldViewData extends TextAreaFieldViewData
{
    /**
     * @param  int  $rows  how many lines its text area shows before its text scrolls
     */
    public function __construct(
        FieldViewData $field,
        ?string $placeholder,
        int $rows,
        public TabsViewData $tabs,
    ) {
        parent::__construct($field, $placeholder, $rows);
    }
}
