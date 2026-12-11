<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Size;

/**
 * What a value of a display and a piece of code share: a label, a text, how
 * large it is drawn and where it stands across its room. A display draws both
 * as values.
 */
abstract class Value
{
    private Size $size = Size::Medium;

    private HorizontalAlignment $horizontalAlignment = HorizontalAlignment::Left;

    /**
     * @internal A project builds a value with the factory of its place.
     *
     * @param  ?string  $text  the value, written; null or the empty text when it is missing
     */
    public function __construct(
        public readonly string $label,
        public readonly ?string $text,
    ) {}

    /** How large the value is drawn. The label keeps its size. The default is Size::Medium. */
    public function size(Size $size): static
    {
        $this->size = $size;

        return $this;
    }

    /**
     * Where the value stands across its room, its label and its text
     * together: at the left, the default, in the center or at the right. A
     * text that breaks keeps it in each line, and an avatar moves with its
     * text. It is of this value alone: a container gives its values none.
     */
    public function horizontalAlignment(HorizontalAlignment $alignment): static
    {
        $this->horizontalAlignment = $alignment;

        return $this;
    }

    /** Where the value stands across its room. */
    public function resolvedHorizontalAlignment(): HorizontalAlignment
    {
        return $this->horizontalAlignment;
    }

    /** How large the value is drawn. */
    public function resolvedSize(): Size
    {
        return $this->size;
    }
}
