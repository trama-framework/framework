<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Screen;

/**
 * The columns of a component that lays its items out as a grid of CSS: a
 * grid and a section. The component keeps them in its property $columns, a
 * ByScreen of numbers, null where none is written.
 */
trait HasColumns
{
    /**
     * How many columns it has on every screen with no screen
     * (grid-cols-n), or from that screen up (md:grid-cols-n). Written several
     * times, the widest screen that applies wins. Without it, it has one
     * column, as a grid of CSS with no template. Each item says how many
     * columns it takes with ->span() and where it begins with ->start().
     */
    public function columns(int $columns, ?Screen $from = null): static
    {
        return clone ($this, ['columns' => $this->columns->at($columns, $from)]);
    }
}
