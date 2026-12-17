{{--
    The tab Preview of a field of Markdown: the text in the field now, as the panel will show it, asked of the server
    each time the tab is opened with another text, with the one rule of Markdown of the panel. A field drawn open on
    Preview comes with its preview drawn by the server already, and asks nothing. While it is asked, grey lines; with
    no text, a word that says there is nothing to show. A screen reader hears the preview when it arrives.

    $field  the id of the text area of the field
    $empty  what is said when there is no text
    $shown  the text the preview was drawn from on the server, or null for none
    $html   that preview, drawn already, or the empty text
--}}
<div
    class="trama-markdown-preview"
    x-data="tramaMarkdownPreview(@js($field), @js($shown), @js($html))"
    x-on:trama-tab-opened.window="if ($event.detail === $el.closest('[role=tabpanel]')?.id) show()"
    aria-live="polite"
    x-bind:aria-busy="busy ? 'true' : 'false'"
>
    <div class="trama-markdown-waiting" aria-hidden="true" x-show="busy && html === ''" x-cloak>
        <span class="trama-skeleton-bar">&nbsp;</span><span class="trama-skeleton-bar">&nbsp;</span><span class="trama-skeleton-bar">&nbsp;</span>
    </div>
    <p class="trama-markdown-preview-empty" @if ($shown === null || $html !== '') x-cloak @endif x-show="! busy && html === ''">{{ $empty }}</p>
    {{-- What the server drew is in the page at once; after a request the script writes what it answered. --}}
    <div class="trama-markdown" @if ($html === '') x-cloak @endif x-show="html !== ''" x-html="html">{!! $html !!}</div>
</div>
