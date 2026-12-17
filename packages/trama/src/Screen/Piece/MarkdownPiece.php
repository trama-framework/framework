<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;

/**
 * A text written in Markdown, drawn as HTML on the server by the one rule of
 * Markdown of Trama: headings, lists, quotes, code, tables, lists of tasks and
 * links, styled by the panel in the light theme and in the dark one. HTML
 * written inside the text is escaped and shown as text, and a link to an
 * address that runs code loses its address. A text that is null or empty is
 * missing: a short dash, muted, takes its place.
 */
final readonly class MarkdownPiece implements DrawnWhileWaiting, Labelled
{
    use DrawsItsLabel;
    use PlacedInAGrid;

    /** How many grey lines stand for the text while its place loads. */
    private const int LINES_WHILE_WAITING = 3;

    public function __construct(
        public ?string $markdown,
        public ?Label $label = null,
    ) {}

    public function drawn(): string
    {
        return Missing::is($this->markdown) ? Missing::muted() : '<div class="trama-markdown">'.$this->labelledContent().'</div>';
    }

    /** @internal */
    public function labelledContent(): string
    {
        return Missing::is($this->markdown) ? Missing::html() : MarkdownHtml::ofTheApplication()->of((string) $this->markdown);
    }

    /** @internal */
    public function labelledClasses(): string
    {
        return Missing::is($this->markdown) ? Missing::mutedClasses() : 'trama-markdown';
    }

    /**
     * A few grey lines, the last shorter, while its place loads.
     *
     * @internal
     */
    public function drawWaiting(): string
    {
        return '<div class="trama-markdown-waiting" aria-hidden="true">'.str_repeat('<span class="trama-skeleton-bar">&nbsp;</span>', self::LINES_WHILE_WAITING).'</div>';
    }
}
