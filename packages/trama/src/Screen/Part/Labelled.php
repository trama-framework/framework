<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Trama\Screen\Piece\Piece;

/**
 * A piece that may have a label: drawn with it, the label names what the
 * piece draws, above it or below it.
 */
interface Labelled extends Piece
{
    /**
     * Its label, or null for none.
     *
     * @internal
     */
    public function labelPart(): ?Label;

    /**
     * The piece, with no label.
     *
     * @internal
     */
    public function drawn(): string;

    /**
     * What it draws under its label.
     *
     * @internal
     */
    public function labelledContent(): string;

    /**
     * The classes of what it draws under its label: its size, colour and
     * weight.
     *
     * @internal
     */
    public function labelledClasses(): string;
}
