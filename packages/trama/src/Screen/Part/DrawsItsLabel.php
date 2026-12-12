<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

/**
 * A piece that draws its label, the same in every place, with LabelledView:
 * above what it draws, or below it. With no label() it has none.
 */
trait DrawsItsLabel
{
    use HasLabel;

    /** The piece, with its label above it or below it when it has one. */
    public function draw(): string
    {
        return $this->label === null ? $this->drawn() : LabelledView::draw([LabelledView::value($this->label, $this->labelledContent(), $this->labelledClasses())]);
    }

    /**
     * The piece, with no label.
     *
     * @internal
     */
    abstract public function drawn(): string;

    /**
     * What it draws under its label: by default, itself. A piece whose
     * classes go on the box of its label, as a text, answers it bare.
     *
     * @internal
     */
    public function labelledContent(): string
    {
        return $this->drawn();
    }

    /**
     * The classes of what it draws under its label: by default none.
     *
     * @internal
     */
    public function labelledClasses(): string
    {
        return '';
    }
}
