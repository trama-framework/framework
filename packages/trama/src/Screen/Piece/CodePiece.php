<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\Display\CodeHighlighter;
use Trama\Screen\Grammar;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Service\Aligned;
use Trama\Screen\Service\AlignsAcross;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;

/**
 * A piece of code, in a monospaced font, as it is written: escaped, or
 * coloured by its grammar() on the server. Code that is null or empty is
 * missing: a short dash takes its place.
 */
final readonly class CodePiece implements Labelled
{
    use AlignsAcross;
    use DrawsItsLabel;
    use HasSize;
    use PlacedInAGrid;

    /** @var ByScreen<Size> the size of its letters, on every screen and from each screen written */
    public ByScreen $size;

    /** @var ByScreen<?HorizontalAlignment> where its lines stand across its room; null is the one it inherits */
    public ByScreen $horizontalAlignment;

    public function __construct(
        public ?string $code,
        public Grammar $grammar = Grammar::Plain,
        public ?Label $label = null,
    ) {
        /** @var ByScreen<?HorizontalAlignment> $across */
        $across = new ByScreen(null);
        $this->horizontalAlignment = $across;
        /** @var ByScreen<Size> $size */
        $size = new ByScreen(Size::Medium);
        $this->size = $size;
    }

    /**
     * The language the code is written in: its words are coloured as that
     * language colours them, in the light theme and in the dark one. The
     * colours are worked out on the server; nothing is added to the page in
     * the browser. Without it, the code is drawn as it is written.
     */
    public function grammar(Grammar $grammar): self
    {
        return clone ($this, ['grammar' => $grammar]);
    }

    public function drawn(): string
    {
        return '<span class="trama-piece-code '.$this->labelledClasses().'">'.$this->labelledContent().'</span>';
    }

    /** @internal */
    public function labelledContent(): string
    {
        return Missing::is($this->code) ? Missing::html() : new CodeHighlighter()->html((string) $this->code, $this->grammar);
    }

    /** @internal */
    public function labelledClasses(): string
    {
        // Missing code is muted: the dash says nothing.
        return implode(' ', array_filter([
            StyleClasses::size($this->size),
            Missing::is($this->code) ? StyleClasses::color(Color::Muted) : '',
            Aligned::classes($this->horizontalAlignment),
        ], static fn (string $class): bool => $class !== ''));
    }
}
