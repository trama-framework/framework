<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Illuminate\Support\HtmlString;
use Trama\Screen\Page\TabsViewData;
use Trama\Screen\Piece\MarkdownHtml;
use Trama\Texts;

/**
 * A field of a text written in Markdown, built with tabs: Write, a text area
 * where the text is written, and Preview, the text as the panel will show
 * it, drawn by the server with the rule the piece of Markdown draws with, so
 * what is previewed is what is shown. The preview is one request to the panel
 * each time the tab is opened with another text. What is sent is the text as
 * written.
 *
 * It opens on Write, and an answer that marked the field opens Write again,
 * with its message under it. It has no bar of formatting and no upload of
 * files.
 */
class MarkdownField extends TextAreaField
{
    /** Whether it is drawn on Preview: in the gallery, to show the tab. */
    private bool $opensOnPreview = false;

    /**
     * The same field, drawn with Preview open, as the gallery shows it.
     *
     * @internal A field of a form opens on Write.
     */
    public function openOnPreview(): static
    {
        return clone ($this, ['opensOnPreview' => true]);
    }

    public function view(): string
    {
        return 'trama::fields.markdown';
    }

    public function viewData(FieldViewData $field): MarkdownFieldViewData
    {
        $textArea = parent::viewData($field);

        /** @var view-string $box The analyser does not see the views of a package. */
        $box = 'trama::fields.textarea-box';
        /** @var view-string $preview */
        $preview = 'trama::fields.markdown-preview';

        $write = new HtmlString(view($box, ['data' => $textArea, 'browserChecksIt' => false])->render());
        // Drawn open on Preview, the field comes with its preview drawn here: nothing is asked when the page opens.
        $text = $this->opensOnPreview && is_string($field->value) ? $field->value : null;
        $shown = new HtmlString(view($preview, [
            'field' => $field->name,
            'empty' => Texts::of('trama::fields.markdown.nothing'),
            'shown' => $text,
            'html' => $text === null || $text === '' ? '' : MarkdownHtml::ofTheApplication()->of($text),
        ])->render());

        return new MarkdownFieldViewData($field, $textArea->placeholder, $textArea->rows, TabsViewData::of(
            [Texts::of('trama::fields.markdown.write'), Texts::of('trama::fields.markdown.preview')],
            [[$write], [$shown]],
            $this->opensOnPreview ? 1 : 0,
            // Drawn anew, on Write, when its messages change: after an answer that marked it, its message is in sight.
            key: "{$field->name}-markdown-".md5(implode('|', $field->errors)),
            classes: 'trama-tabs-in-field',
        ));
    }
}
