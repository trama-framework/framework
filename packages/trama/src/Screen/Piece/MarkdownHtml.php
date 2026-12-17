<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\ExternalLink\ExternalLinkProcessor;

/**
 * The one rule that turns a text written in Markdown into the HTML the panel
 * shows, on the server: the piece of Markdown and the preview of the field of
 * Markdown both draw through it, so the preview is what the page will show.
 *
 * It is CommonMark with the extension of GitHub that Laravel's Str::markdown()
 * already brings: tables, lists of tasks, struck text and addresses written
 * bare turned into links. HTML written inside the text does not pass: it is
 * escaped and shown as text. A link or a picture to an address that runs
 * code, such as javascript:, loses its address. A link to another site opens
 * in a new tab, with nothing of the panel handed to it, as a text with
 * link() does.
 *
 * @internal
 */
final readonly class MarkdownHtml
{
    /** How deep blocks may be written inside one another: deeper ones are drawn as text, so no text costs the server without end. */
    private const int DEEPEST = 50;

    /** The one of the application, for a piece that is built with no services. */
    public static function ofTheApplication(): self
    {
        return app(self::class);
    }

    /** The HTML of a text written in Markdown, everything it holds escaped. */
    public function of(string $markdown): string
    {
        // A link is of another site when it is not of the one the panel answers on, in this request.
        $host = app(Request::class)->getHost();

        return Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => self::DEEPEST,
            'external_link' => [
                'internal_hosts' => $host === '' ? [] : [$host],
                'open_in_new_window' => true,
                'nofollow' => ExternalLinkProcessor::APPLY_NONE,
                'noopener' => ExternalLinkProcessor::APPLY_EXTERNAL,
                'noreferrer' => ExternalLinkProcessor::APPLY_EXTERNAL,
            ],
        ], [new ExternalLinkExtension]);
    }
}
