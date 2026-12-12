<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Service\StylesText;
use Trama\Screen\Size;
use Trama\Screen\Weight;

/**
 * How the label of a component is drawn: hidden, read by a screen reader
 * alone; below what it names; with an icon; and its size, colour, weight and
 * alignment. Each by screen.
 */
final readonly class LabelStyle
{
    use HasIcon;
    use StylesText;

    /** @var ByScreen<?Size> the size of its text; null is the one of a label */
    public ByScreen $size;

    /** @var ByScreen<?Color> the colour of its text; null is the one of a label */
    public ByScreen $color;

    /** @var ByScreen<?Weight> the weight of its text; null is the one of a label */
    public ByScreen $weight;

    /** @var ByScreen<?HorizontalAlignment> where it stands across its room; null is the one it inherits */
    public ByScreen $horizontalAlignment;

    /** @var ByScreen<bool> whether it is read by a screen reader alone */
    public ByScreen $hidden;

    /** @var ByScreen<bool> whether it stands below what it names */
    public ByScreen $below;

    /** @internal A project receives a style in the function of label(). */
    public function __construct(public ?IconPart $icon = null)
    {
        /** @var ByScreen<?Size> $size */
        $size = new ByScreen(null);
        /** @var ByScreen<?Color> $color */
        $color = new ByScreen(null);
        /** @var ByScreen<?Weight> $weight */
        $weight = new ByScreen(null);
        /** @var ByScreen<?HorizontalAlignment> $alignment */
        $alignment = new ByScreen(null);
        /** @var ByScreen<bool> $no */
        $no = new ByScreen(false);
        $this->size = $size;
        $this->color = $color;
        $this->weight = $weight;
        $this->horizontalAlignment = $alignment;
        $this->hidden = $no;
        $this->below = $no;
    }

    /** The label is not seen: a screen reader still reads it. From that screen up, or on every screen with no screen. */
    public function hide(?Screen $from = null): self
    {
        return clone ($this, ['hidden' => $this->hidden->at(true, $from)]);
    }

    /**
     * The label under what it names, not above it: for a number that reads
     * first, and its label under it. A screen reader still reads it first.
     * From that screen up, or on every screen with no screen.
     */
    public function below(?Screen $from = null): self
    {
        return clone ($this, ['below' => $this->below->at(true, $from)]);
    }

    /**
     * The classes of the label: its size, colour, weight and alignment, and
     * whether it is seen.
     *
     * @internal
     */
    public function classes(): string
    {
        return trim($this->textClasses().' '.StyleClasses::hidden($this->hidden));
    }

    /**
     * Whether it stands below what it names on some screen.
     *
     * @internal
     */
    public function isBelow(): bool
    {
        return in_array(true, $this->below->written(), true);
    }

    /**
     * The icon of the label, drawn, or the empty text.
     *
     * @internal
     */
    public function iconHtml(): string
    {
        return $this->icon?->html(Size::Small, 'trama-label-icon') ?? '';
    }
}
