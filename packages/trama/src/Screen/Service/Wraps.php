<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use Trama\Screen\Screen;

/**
 * What a component holds goes on a new line where it does not fit, by
 * screen: the text of a cell, instead of widening the table; the items of a
 * row, as flex-wrap. The component keeps it in its property $wraps, a
 * ByScreen of whether it breaks.
 */
trait Wraps
{
    /**
     * What it holds goes on a new line where it does not fit: the text of a
     * cell, for a title or a message, instead of widening the table; the
     * items of a row, instead of shrinking. By default none. From that
     * screen up, or on every screen with no screen.
     */
    public function wrap(?Screen $from = null): static
    {
        return clone ($this, ['wraps' => $this->wraps->at(true, $from)]);
    }
}
