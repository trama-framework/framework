<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Service\AlignsAcross;
use Trama\Screen\Service\HasColor;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\HasWeight;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;
use Trama\Screen\Weight;

/**
 * How the label of a component is drawn: hidden, read by a screen reader
 * alone; below what it names; with an icon; and its size, colour, weight
 * and alignment, by screen where it applies.
 */
final readonly class LabelStyle
{
    use AlignsAcross;
    use HasColor;
    use HasIcon;
    use HasSize;
    use HasWeight;

    /** @var ByScreen<?Size> the size of its text; null is the one of a label */
    public ByScreen $size;

    /** @var ByScreen<HorizontalAlignment> where it stands across its room */
    public ByScreen $horizontalAlignment;

    /** @internal A project receives a style in the function of label(). */
    public function __construct(
        public bool $hidden = false,
        public bool $isBelow = false,
        public ?IconPart $icon = null,
        public ?Color $color = null,
        public ?Weight $weight = null,
    ) {
        /** @var ByScreen<?Size> $size */
        $size = new ByScreen(null);
        /** @var ByScreen<HorizontalAlignment> $alignment */
        $alignment = new ByScreen(HorizontalAlignment::Left);
        $this->size = $size;
        $this->horizontalAlignment = $alignment;
    }

    /** The label is not seen: a screen reader still reads it. */
    public function hide(): self
    {
        return clone ($this, ['hidden' => true]);
    }

    /**
     * The label under what it names, not above it: for a number that reads
     * first, and its label under it. A screen reader still reads it first.
     */
    public function below(): self
    {
        return clone ($this, ['isBelow' => true]);
    }

    /**
     * The classes of the label: its size, colour, weight and alignment, and
     * whether it is seen.
     *
     * @internal
     */
    public function classes(): string
    {
        return trim($this->textClasses().($this->hidden ? ' fi-sr-only' : ''));
    }

    /**
     * The classes of its text: its size, colour, weight and alignment.
     *
     * @internal
     */
    public function textClasses(): string
    {
        return implode(' ', array_filter([
            StyleClasses::size($this->size),
            StyleClasses::color($this->color),
            StyleClasses::weight($this->weight),
            StyleClasses::horizontalAlignment($this->horizontalAlignment),
        ], static fn (string $class): bool => $class !== ''));
    }

    /**
     * The icon of the label, drawn, or the empty text.
     *
     * @internal
     */
    public function iconHtml(): string
    {
        return $this->icon?->html(IconSize::Small, 'trama-label-icon') ?? '';
    }
}
