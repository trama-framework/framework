<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Service\Aligned;
use Trama\Screen\Service\AlignsAcross;
use Trama\Screen\Service\ClampsLines;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\HasWeight;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;
use Trama\Screen\Weight;

/**
 * A text, escaped, with its size, colour and weight. A text that is null or
 * empty is missing: a short dash, muted, takes its place, and a screen
 * reader says there is none. With link(), the text leads somewhere.
 */
final readonly class TextPiece implements DrawnInAPlace, DrawnWhileWaiting, Labelled
{
    use AlignsAcross;
    use ClampsLines;
    use DrawsItsLabel;
    use HasColor;
    use HasSize;
    use HasWeight;
    use PlacedInAGrid;

    /** @var ByScreen<?Size> the size of the text, on every screen and from each screen written */
    public ByScreen $size;

    /** @var ByScreen<?HorizontalAlignment> where its lines stand across its room; null is the one it inherits */
    public ByScreen $horizontalAlignment;

    /** @var ByScreen<?Color> its colour, on every screen and from each screen written; null is the one of its place */
    public ByScreen $color;

    /** @var ByScreen<?Weight> its weight, on every screen and from each screen written; null is the one of its place */
    public ByScreen $weight;

    /** @var ByScreen<?int> the lines it is shown in at most, on every screen and from each screen written; null for no limit */
    public ByScreen $lines;

    /**
     * @param  ?TextLink  $link  where the text leads, or null for a text that leads nowhere
     * @param  ?TextTime  $time  the moment the text tells, for a date written relative to now
     */
    public function __construct(
        public ?string $text,
        public ?Label $label = null,
        public ?TextLink $link = null,
        public ?TextTime $time = null,
    ) {
        /** @var ByScreen<?HorizontalAlignment> $across */
        $across = new ByScreen(null);
        /** @var ByScreen<?Size> $size */
        $size = new ByScreen(null);
        /** @var ByScreen<?Color> $color */
        $color = new ByScreen(null);
        /** @var ByScreen<?Weight> $weight */
        $weight = new ByScreen(null);
        /** @var ByScreen<?int> $lines */
        $lines = new ByScreen(null);
        $this->horizontalAlignment = $across;
        $this->size = $size;
        $this->color = $color;
        $this->weight = $weight;
        $this->lines = $lines;
    }

    /**
     * The text leads somewhere, as a link of HTML, and stays a text, with its
     * size, colour and weight: ->link('https://acme.test/orders/12') to an
     * address written whole, or ->link(OrderPage::class, id: $id) to a page
     * of the panel, with the values of its address by name, checked when the
     * text is drawn as openInPage() checks them. An address of another site
     * opens in a new tab. An address that runs code, such as javascript:, is
     * refused, and so is an empty one. A null address leads nowhere: the text
     * is drawn with no link, as while a display loads, or when the API sends
     * no address: ->link($repository?->htmlUrl). A text that is missing leads
     * nowhere either: its dash is no link. In a row that opens a page, the
     * link of the text wins over the one of the row.
     *
     * @param  ?string  $address  an address written whole, the class of a page of the panel, or null for nowhere
     * @param  string  ...$values  for a page, the values of its address, each by its name
     */
    public function link(?string $address, string ...$values): self
    {
        return clone ($this, ['link' => TextLink::of($address, $values, TextLink::ofText($this->text))]);
    }

    /**
     * The same text, with the size, colour, weight, alignment and lines of
     * a date: a date is drawn as a text is.
     *
     * @internal
     */
    public function lookingAs(DatePiece $date): self
    {
        return clone ($this, [
            'size' => $date->size,
            'color' => $date->color,
            'weight' => $date->weight,
            'horizontalAlignment' => $date->horizontalAlignment,
            'lines' => $date->lines,
        ]);
    }

    /** Whether the text is missing: null or empty. */
    public function isMissing(): bool
    {
        return Missing::is($this->text);
    }

    /**
     * The same text with no colour of its own: on a page, its paragraph
     * says the colour.
     *
     * @internal
     */
    public function withoutColor(): self
    {
        /** @var ByScreen<?Color> $none */
        $none = new ByScreen(null);

        return clone ($this, ['color' => $none]);
    }

    /**
     * The grey bar of the text while its place loads, in its size, so the
     * skeleton has the height the text will have.
     *
     * @internal
     */
    public function drawWaiting(): string
    {
        // Its classes as they will be: what is missing is not known yet.
        return '<span class="'.$this->classes($this->color).'"><span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span></span>';
    }

    public function drawn(): string
    {
        $classes = $this->labelledClasses();

        // In so many lines at most, the text is one box with its classes: a new line after it is not one more line.
        if ($this->lines->written() !== [] && ! $this->isMissing()) {
            [$clamp, $style] = StyleClasses::lineClamp($this->lines);
            $text = e((string) $this->text);

            return '<span class="'.trim($clamp.' '.$classes).'" style="'.$style.'" title="'.$text.'">'.$this->inner($text).'</span>';
        }

        $content = $this->labelledContent();

        return $classes === '' ? $content : '<span class="'.$classes.'">'.$content.'</span>';
    }

    /** @internal */
    public function labelledContent(): string
    {
        if ($this->isMissing()) {
            return Missing::html();
        }

        $text = e((string) $this->text);

        if ($this->lines->written() === []) {
            return $this->inner($text);
        }

        [$clamp, $style] = StyleClasses::lineClamp($this->lines);

        return '<span class="'.$clamp.'" style="'.$style.'" title="'.$text.'">'.$this->inner($text).'</span>';
    }

    /** The text, escaped already, in its time element when it tells a moment, and in its link when it leads somewhere. */
    private function inner(string $text): string
    {
        $inner = $this->time === null ? $text : $this->time->html($text);

        return $this->link === null ? $inner : $this->link->html($inner);
    }

    /** @internal */
    public function labelledClasses(): string
    {
        // A missing text is muted, whatever its colour: the dash says nothing.
        /** @var ByScreen<?Color> $muted */
        $muted = new ByScreen(Color::Muted);

        return $this->classes($this->isMissing() ? $muted : $this->color);
    }

    /** @param  ByScreen<?Color>  $color */
    private function classes(ByScreen $color): string
    {
        return implode(' ', array_filter([
            StyleClasses::size($this->size),
            StyleClasses::color($color),
            StyleClasses::weight($this->weight),
            Aligned::classes($this->horizontalAlignment),
        ], static fn (string $class): bool => $class !== ''));
    }

    /** On a page, a text is a paragraph, in the colour of the text unless a colour is said. */
    public function drawIn(Place $place): ?string
    {
        return $place === Place::Page ? '<p class="trama-piece-text '.StyleClasses::color($this->color->orElse(Color::Default)).'">'.$this->withoutColor()->drawn().'</p>' : null;
    }
}
