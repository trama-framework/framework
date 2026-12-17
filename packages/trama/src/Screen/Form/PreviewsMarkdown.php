<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Livewire\Attributes\Renderless;
use Trama\Screen\Piece\MarkdownHtml;

/**
 * What the tab Preview of a field of Markdown asks of the component its form
 * is drawn in: the text as the panel will show it, by the one rule of
 * Markdown. It reads nothing and changes nothing, so the component is not
 * drawn again.
 *
 * @internal
 */
trait PreviewsMarkdown
{
    /**
     * The HTML of a text written in Markdown, everything it holds escaped.
     * What is not a text previews as nothing.
     *
     * @internal Called by Livewire, from the tab Preview of a field of Markdown.
     */
    #[Renderless]
    public function markdownPreview(mixed $text): string
    {
        return is_string($text) ? MarkdownHtml::ofTheApplication()->of($text) : '';
    }
}
