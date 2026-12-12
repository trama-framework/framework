<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Trama\Screen\Block\PlacedInAGrid;
use Trama\Screen\ByScreen;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Screen;
use Trama\Screen\Service\AlignsAcross;
use Trama\Screen\Service\HasSize;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;

/**
 * What a value of a display and a piece of code share: a label, a text, how
 * large it is drawn and where it stands across its room. A display draws both
 * as values.
 */
abstract class Value
{
    use AlignsAcross;
    use HasSize;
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
        return StyleClasses::size($this->size);
    }

    /**
     * The classes of where it stands across its room: none at the left on
     * every screen, and one from each screen written.
     *
     * @internal
     */
    public function alignmentClasses(): string
    {
        return StyleClasses::horizontalAlignment($this->horizontalAlignment);
    }
}
