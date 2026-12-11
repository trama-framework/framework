<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Phiki\Grammar\Grammar as PhikiGrammar;
use Phiki\Phiki;
use Phiki\Theme\Theme;
use Trama\Screen\Grammar;

/**
 * Writes a piece of code as a display draws it: as it is written, escaped,
 * or coloured by its language on the server, in the light theme and in the
 * dark one at once, so the page follows the theme of the panel and the
 * browser receives no library.
 *
 * @internal
 */
final readonly class CodeHighlighter
{
    public function __construct(private Phiki $phiki = new Phiki) {}

    public function html(string $code, Grammar $grammar): string
    {
        $language = match ($grammar) {
            Grammar::Plain => null,
            Grammar::Json => PhikiGrammar::Json,
            Grammar::Php => PhikiGrammar::Php,
            Grammar::Sql => PhikiGrammar::Sql,
            Grammar::Yaml => PhikiGrammar::Yaml,
            Grammar::Xml => PhikiGrammar::Xml,
            Grammar::Html => PhikiGrammar::Html,
            Grammar::Shell => PhikiGrammar::Shellscript,
            Grammar::Markdown => PhikiGrammar::Markdown,
        };

        if ($language === null) {
            return '<pre class="trama-code"><code>'.e($code).'</code></pre>';
        }

        $html = $this->phiki->codeToHtml($code, $language, ['light' => Theme::GithubLight, 'dark' => Theme::GithubDark])->toString();

        // The box of the panel around the colours of the language: its padding, its corners, its height.
        return (string) preg_replace('/^<pre class="phiki /', '<pre class="trama-code phiki ', $html, 1);
    }
}
