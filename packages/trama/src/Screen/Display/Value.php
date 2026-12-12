<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Size;

/**
 * What a value of a display and a piece of code share: a label, a text, how
 * large it is drawn and where it stands across its room. A display draws both
 * as values.
 */
abstract class Value
{
    use PlacedInAGrid;

    /** @var ByScreen<Size> */
    private ByScreen $size;

    /** @var ByScreen<HorizontalAlignment> */
    private ByScreen $horizontalAlignment;

    /**
     * @internal A project builds a value with the factory of its place.
     *
     * @param  ?string  $text  the value, written; null or the empty text when it is missing
     */
    public function __construct(
        public readonly string $label,
        public readonly ?string $text,
    ) {
        /** @var ByScreen<Size> $size */
        $size = new ByScreen(Size::Medium);
        /** @var ByScreen<HorizontalAlignment> $alignment */
        $alignment = new ByScreen(HorizontalAlignment::Left);
        $this->size = $size;
        $this->horizontalAlignment = $alignment;
    }

    /**
     * How large the value is drawn, from that screen up, or on every screen
     * with no screen; written several times, the widest screen that applies
     * wins. The label keeps its size. The default is Size::Medium.
     */
    public function size(Size $size, ?Screen $from = null): static
    {
        $this->size = $this->size->at($size, $from);

        return $this;
    }

    /**
     * Where the value stands across its room, its label and its text
     * together: at the left, the default, in the center or at the right. A
     * text that breaks keeps it in each line, and an avatar moves with its
     * text. It is of this value alone: a container gives its values none.
     * From that screen up, or on every screen with no screen; written
     * several times, the widest screen that applies wins.
     */
    public function horizontalAlignment(HorizontalAlignment $alignment, ?Screen $from = null): static
    {
        $this->horizontalAlignment = $this->horizontalAlignment->at($alignment, $from);

        return $this;
    }

    /** Where the value stands across its room, on every screen. */
    public function resolvedHorizontalAlignment(): HorizontalAlignment
    {
        return $this->horizontalAlignment->base;
    }

    /** How large the value is drawn, on every screen. */
    public function resolvedSize(): Size
    {
        return $this->size->base;
    }

    /**
     * The classes of its size, on every screen and from each screen written.
     *
     * @internal
     */
    public function sizeClasses(): string
    {
        return $this->size->classes(static fn (Size $size): string => 'trama-display-size-'.$size->key());
    }

    /**
     * The classes of where it stands across its room: none at the left on
     * every screen, and one from each screen written.
     *
     * @internal
     */
    public function alignmentClasses(): string
    {
        return $this->horizontalAlignment->classes(static fn (HorizontalAlignment $alignment, bool $atAScreen): string => $alignment === HorizontalAlignment::Left && ! $atAScreen ? '' : 'trama-align-'.strtolower($alignment->name));
    }
}
