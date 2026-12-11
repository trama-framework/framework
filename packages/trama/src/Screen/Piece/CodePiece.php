<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Display\CodeHighlighter;
use Trama\Screen\Display\Value;
use Trama\Screen\Grammar;
use Trama\Screen\Size;

/**
 * A piece of code with its label above it, in a monospaced font, as it is
 * written: escaped, or coloured by its grammar() on the server. In a display
 * it is drawn as a value; in a cell or on a page it draws itself the same
 * way. It has what code has: a label, hideLabel(), grammar(), size() and
 * horizontalAlignment().
 */
final class CodePiece extends Value implements Piece
{
    private Grammar $grammar = Grammar::Plain;

    private bool $labelHidden = false;

    /**
     * The language the code is written in: its words are coloured as that
     * language colours them, in the light theme and in the dark one. The
     * colours are worked out on the server; nothing is added to the page in
     * the browser. Without it, the code is drawn as it is written.
     */
    public function grammar(Grammar $grammar): static
    {
        $this->grammar = $grammar;

        return $this;
    }

    /**
     * The language of the code, for its colours.
     *
     * @internal
     */
    public function resolvedGrammar(): Grammar
    {
        return $this->grammar;
    }

    /** The label is not seen: a screen reader still reads it. */
    public function hideLabel(): static
    {
        $this->labelHidden = true;

        return $this;
    }

    /**
     * Whether the label is read and not seen.
     *
     * @internal
     */
    public function isLabelHidden(): bool
    {
        return $this->labelHidden;
    }

    /**
     * The code drawn alone, as a display draws it in the place of a text:
     * escaped, or coloured by its grammar.
     *
     * @internal
     */
    public function codeHtml(CodeHighlighter $highlighter): string
    {
        return $highlighter->html((string) $this->text, $this->grammar);
    }

    public function draw(): string
    {
        $size = 'trama-display-size-'.match ($this->resolvedSize()) {
            Size::Small => 'small',
            Size::Medium => 'medium',
            Size::Large => 'large',
            Size::ExtraLarge => 'extra-large',
        };
        $label = '<span class="trama-display-label'.($this->labelHidden ? ' fi-sr-only' : '').'">'.e($this->label).'</span>';
        $code = $this->text === null || $this->text === ''
            ? '<span class="trama-badge-missing" aria-hidden="true">'.e(self::text('missing')).'</span><span class="fi-sr-only">'.e(self::text('missing_label')).'</span>'
            : $this->codeHtml(new CodeHighlighter);

        return '<span class="trama-piece-code '.$size.'">'.$label.$code.'</span>';
    }

    private static function text(string $key): string
    {
        $text = __("trama::display.{$key}");

        return is_string($text) ? $text : $key;
    }
}
