<?php

declare(strict_types=1);

use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Gallery\GalleryStory;
use Trama\Screen\Piece\MarkdownHtml;
use Trama\Screen\Piece\PieceFactory;
use Trama\Screen\Table\CellFactory;

/*
 * Markdown: one rule that turns it into HTML on the server, for the piece and
 * for the preview of the field. HTML written inside passes as text, a link
 * that runs code loses its address, and a link to another site opens in a
 * new tab.
 */

dataset('places of markdown', [
    'a display' => [fn (): PieceFactory => new DisplayFactory],
    'a cell' => [fn (): PieceFactory => new CellFactory],
    'a page' => [fn (): PieceFactory => new BlockFactory],
]);

it('draws headings, lists, quotes, code, tables, lists of tasks and struck text', function (): void {
    $html = app(MarkdownHtml::class)->of(<<<'MD'
        # Loom

        Weaves *threads* into **cloth**.

        - warp
        - weft

        1. thread
        2. weave

        > A quote.

        ```php
        echo 'loom';
        ```

        | Part | Count |
        |------|------:|
        | Warp | 12    |

        - [x] spun
        - [ ] woven

        ~~old~~ and `inline`
        MD);

    expect($html)->toContain('<h1>Loom</h1>')
        ->toContain('<em>threads</em>')
        ->toContain('<strong>cloth</strong>')
        ->toContain("<ul>\n<li>warp</li>")
        ->toContain("<ol>\n<li>thread</li>")
        ->toContain("<blockquote>\n<p>A quote.</p>")
        ->toContain('<pre><code class="language-php">echo \'loom\';')
        ->toContain('<table>')
        ->toContain('<th align="right">Count</th>')
        ->toContain('<input checked="" disabled="" type="checkbox"> spun')
        ->toContain('<input disabled="" type="checkbox"> woven')
        ->toContain('<del>old</del>')
        ->toContain('<code>inline</code>');
});

it('shows HTML written in the text as text, so a script and an onerror reach the page and run nothing', function (): void {
    $html = app(MarkdownHtml::class)->of(<<<'MD'
        Before <script>alert('stolen')</script> after.

        <img src="x" onerror="alert('stolen')">

        <div onclick="alert('stolen')">A block of HTML</div>
        MD);

    expect($html)->not->toContain('<script')
        ->not->toContain('<img')
        ->not->toContain('<div')
        ->toContain('&lt;script&gt;alert(\'stolen\')&lt;/script&gt;')
        ->toContain('&lt;img src="x" onerror="alert(\'stolen\')"&gt;')
        ->toContain('&lt;div onclick="alert(\'stolen\')"&gt;A block of HTML&lt;/div&gt;');
});

it('drops the address of a link or of a picture that runs code', function (): void {
    $html = app(MarkdownHtml::class)->of('[Click](javascript:alert(1)) and [data](data:text/html;base64,PHNjcmlwdD4=) and ![x](javascript:alert(1)) and <javascript:alert(1)>');

    expect($html)->not->toContain('javascript:alert(1)"')
        ->not->toContain('href="javascript')
        ->not->toContain('href="data:')
        ->not->toContain('src="javascript')
        ->toContain('<a>Click</a>');
});

it('opens a link to another site in a new tab, with nothing of the panel handed to it, and a link of the site where it is', function (): void {
    $html = app(MarkdownHtml::class)->of('[Elsewhere](https://acme.test/loom), [Here](http://localhost/orders), [Root](/orders) and https://acme.test/bare');

    expect($html)->toContain('<a rel="noopener noreferrer" target="_blank" href="https://acme.test/loom">Elsewhere</a>')
        ->toContain('<a href="http://localhost/orders">Here</a>')
        ->toContain('<a href="/orders">Root</a>')
        ->toContain('<a rel="noopener noreferrer" target="_blank" href="https://acme.test/bare">https://acme.test/bare</a>');
});

it('draws the piece of Markdown in its box, the same in every place', function (Closure $factory): void {
    expect($factory()->markdown("## Notes\n\nA <b>bold</b> claim.")->draw())
        ->toBe("<div class=\"trama-markdown\"><h2>Notes</h2>\n<p>A &lt;b&gt;bold&lt;/b&gt; claim.</p>\n</div>");
})->with('places of markdown');

it('draws a text of Markdown that is missing as an absent value is drawn, in every place', function (Closure $factory): void {
    $missing = '<span class="trama-display-color-muted"><span aria-hidden="true">-</span><span class="fi-sr-only">None</span></span>';

    expect($factory()->markdown(null)->draw())->toBe($missing)
        ->and($factory()->markdown('')->draw())->toBe($missing);
})->with('places of markdown');

it('draws the piece under its label, as every piece with a label', function (): void {
    $html = new DisplayFactory()->markdown('**Bold**')->label('Body')->draw();

    expect($html)->toContain('<dt class="trama-display-label">Body</dt>')
        ->toContain('<dd class="trama-display-text trama-markdown"><p><strong>Bold</strong></p>');
});

it('waits, in a display that loads, in a few grey lines, with its label and without', function (): void {
    $display = new DisplayFactory;
    $html = app(DisplayRenderer::class)->skeleton([
        $display->markdown(null),
        $display->markdown(null)->label('Body'),
    ], GalleryStory::loading())->render();

    expect(substr_count($html, '<div class="trama-markdown-waiting" aria-hidden="true">'))->toBe(2)
        ->and(substr_count($html, '<span class="trama-skeleton-bar">&nbsp;</span>'))->toBe(6)
        ->and($html)->toContain('<dt class="trama-display-label">Body</dt>');
});
