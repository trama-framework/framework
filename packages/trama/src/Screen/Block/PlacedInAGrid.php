<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Screen\Screen;

/**
 * What an item of a grid, or of a section, which has columns as a grid has,
 * says of its place: a block or a piece of a page, a piece of a display.
 * Outside a grid and a section it changes nothing.
 */
trait PlacedInAGrid
{
    /** Where it stands in a grid; unset until span(), spanFull() or start() is written, on a copy. */
    public readonly Placement $placement;

    /**
     * How many columns the item takes in its grid or section, on every screen with no
     * screen (col-span-n), or from that screen up (md:col-span-n). Written
     * several times, the widest screen that applies wins. Without it, an item
     * takes one column. Wider than its grid on a screen, the grid gains a
     * column there, as in CSS.
     */
    public function span(int $columns, ?Screen $from = null): static
    {
        return clone ($this, ['placement' => $this->placement()->withSpan($columns, $from)]);
    }

    /** The item takes the whole row of its grid or section, on every screen. */
    public function spanFull(): static
    {
        return clone ($this, ['placement' => $this->placement()->full()]);
    }

    /**
     * The column the item begins at, on every screen with no screen
     * (col-start-n), or from that screen up (md:col-start-n): the room before
     * it is left empty.
     */
    public function start(int $column, ?Screen $from = null): static
    {
        return clone ($this, ['placement' => $this->placement()->withStart($column, $from)]);
    }

    /**
     * Where the item stands in a grid: by default one column, where it falls.
     *
     * @internal
     */
    public function placement(): Placement
    {
        return isset($this->placement) ? $this->placement : new Placement;
    }
}
