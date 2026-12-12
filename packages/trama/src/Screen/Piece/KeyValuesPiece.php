<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use LogicException;
use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Service\Aligned;
use Trama\Screen\Service\AlignsAcross;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\HasWeight;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;
use Trama\Screen\Weight;
use Trama\Texts;

/**
 * Keys and values: a map, such as the headers or the metadata of a record,
 * drawn as two columns, a key and its value in each line, in the order of
 * the map. A long map shows its first lines and says how many more it has.
 * A value is written as it is; a yes or no as "true" or "false"; null as the
 * short dash. A map that is null or empty is missing: a short dash takes its
 * place.
 */
final readonly class KeyValuesPiece implements Labelled
{
    use AlignsAcross;
    use DrawsItsLabel;
    use HasColor;
    use HasSize;
    use HasWeight;
    use PlacedInAGrid;

    /** @var ByScreen<?HorizontalAlignment> where its lines stand across its room; null is the one it inherits */
    public ByScreen $horizontalAlignment;

    /** @var ByScreen<?Size> the size of its letters, on every screen and from each screen written; null is the small letters of a map */
    public ByScreen $size;

    /** @var ByScreen<?Color> the colour of its letters, on every screen and from each screen written; null is the one of its place */
    public ByScreen $color;

    /** @var ByScreen<?Weight> the weight of its letters, on every screen and from each screen written; null is the one of its place */
    public ByScreen $weight;

    /**
     * @param  ?array<array-key, scalar|null>  $entries
     * @param  int  $shown  how many lines are shown, at most
     */
    public function __construct(
        public ?array $entries,
        public int $shown = 10,
        public ?Label $label = null,
    ) {
        /** @var ByScreen<?HorizontalAlignment> $across */
        $across = new ByScreen(null);
        $this->horizontalAlignment = $across;
        /** @var ByScreen<?Size> $size */
        $size = new ByScreen(null);
        $this->size = $size;
        /** @var ByScreen<?Color> $color */
        $color = new ByScreen(null);
        /** @var ByScreen<?Weight> $weight */
        $weight = new ByScreen(null);
        $this->color = $color;
        $this->weight = $weight;
        if ($shown < 1) {
            throw new LogicException("Keys and values show at least 1 line, and were given {$shown}.");
        }
    }

    public function drawn(): string
    {
        if ($this->isMissing()) {
            return '<span class="'.$this->labelledClasses().'">'.Missing::html().'</span>';
        }

        $classes = $this->ownClasses();

        return $classes === '' ? $this->entriesHtml() : '<div class="'.$classes.'">'.$this->entriesHtml().'</div>';
    }

    /** The lines of the map, and how many more it has. */
    private function entriesHtml(): string
    {
        $entries = $this->entries ?? [];

        $lines = '';

        foreach (array_slice($entries, 0, $this->shown, true) as $key => $entry) {
            $text = match (true) {
                $entry === null || $entry === '' => Missing::html(),
                is_bool($entry) => $entry ? 'true' : 'false',
                default => e((string) $entry),
            };

            $lines .= '<div class="trama-key-value"><dt class="trama-key">'.e((string) $key).'</dt><dd class="trama-key-value-text">'.$text.'</dd></div>';
        }

        $more = max(0, count($entries) - $this->shown);
        $rest = $more === 0 ? '' : '<p class="trama-key-values-more">'.e(Texts::of('trama::display.more', ['count' => (string) $more])).'</p>';

        return '<dl class="trama-key-values">'.$lines.'</dl>'.$rest;
    }

    /** @internal */
    public function labelledContent(): string
    {
        return $this->isMissing() ? Missing::html() : $this->entriesHtml();
    }

    /** @internal */
    public function labelledClasses(): string
    {
        // A missing map is muted: the dash says nothing.
        return trim(($this->isMissing() ? Missing::mutedClasses() : '').' '.$this->ownClasses());
    }

    /** Its alignment, its size, its colour and its weight: a size makes the letters of the map the ones of that size. */
    private function ownClasses(): string
    {
        $size = StyleClasses::size($this->size);

        return implode(' ', array_filter([
            Aligned::classes($this->horizontalAlignment),
            $size === '' ? '' : 'trama-sized '.$size,
            $this->isMissing() ? '' : StyleClasses::color($this->color),
            StyleClasses::weight($this->weight),
        ], static fn (string $class): bool => $class !== ''));
    }

    private function isMissing(): bool
    {
        return $this->entries === null || $this->entries === [];
    }
}
