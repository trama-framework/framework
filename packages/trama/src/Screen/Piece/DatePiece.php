<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use DateTimeImmutable;
use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Part\DrawsItsLabel;
use Trama\Screen\Part\Label;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Service\AlignsAcross;
use Trama\Screen\Service\ClampsLines;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\HasWeight;
use Trama\Screen\Service\RelativeToNow;
use Trama\Screen\Size;
use Trama\Screen\Weight;

/**
 * A date, drawn as a text is, with its size, colour and weight: its day, or
 * its day and its hour, as the language of the application writes them, or
 * relative to now with relative(). A date that is null is missing: a short
 * dash, muted, takes its place.
 */
final readonly class DatePiece implements DrawnInAPlace, DrawnWhileWaiting, Labelled
{
    use AlignsAcross;
    use ClampsLines;
    use DrawsItsLabel;
    use HasColor;
    use HasSize;
    use HasWeight;
    use PlacedInAGrid;
    use RelativeToNow;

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
     * @internal A project builds a date with the factory of its place: date() or dateTime().
     *
     * @param  bool  $withHour  whether it is an instant, drawn with its hour, or a day
     * @param  bool  $isRelative  whether it is written relative to now
     */
    public function __construct(
        public ?DateTimeImmutable $date,
        public bool $withHour,
        public bool $isRelative = false,
        public ?Label $label = null,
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
     * The date as the text it is drawn as, written now: relative to this
     * moment, in its time element, or as the language of the application
     * writes it.
     *
     * @internal
     */
    public function asText(): TextPiece
    {
        if ($this->date === null) {
            return new TextPiece(null)->lookingAs($this);
        }

        $dates = DateText::ofTheApplication();
        $whole = $this->withHour ? $dates->dayAndHour($this->date) : $dates->day($this->date);

        if (! $this->isRelative) {
            return new TextPiece($whole)->lookingAs($this);
        }

        $time = new TextTime($this->date->format($this->withHour ? DATE_ATOM : 'Y-m-d'), $whole);

        return new TextPiece($dates->relative($this->date, $this->withHour), time: $time)->lookingAs($this);
    }

    public function drawn(): string
    {
        return $this->asText()->drawn();
    }

    /** @internal */
    public function labelledContent(): string
    {
        return $this->asText()->labelledContent();
    }

    /** @internal */
    public function labelledClasses(): string
    {
        return $this->asText()->labelledClasses();
    }

    /** @internal */
    public function drawWaiting(): string
    {
        return $this->asText()->drawWaiting();
    }

    /** On a page, a date is a paragraph, as a text is. */
    public function drawIn(Place $place): ?string
    {
        return $this->asText()->drawIn($place);
    }
}
