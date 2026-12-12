<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

/**
 * What a cell holds breaks in lines, instead of widening the table. The
 * component keeps it in its property $wraps.
 */
trait Wraps
{
    /**
     * What the cell holds breaks in lines where it needs to, instead of
     * staying on one line and widening the table: for a title or a message.
     */
    public function wrap(): static
    {
        return clone ($this, ['wraps' => true]);
    }
}
