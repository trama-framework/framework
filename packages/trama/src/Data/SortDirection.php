<?php

declare(strict_types=1);

namespace Trama\Data;

/** The direction a list is sorted in. */
enum SortDirection
{
    case Ascending;
    case Descending;

    /** The other direction. */
    public function opposite(): self
    {
        return $this === self::Ascending ? self::Descending : self::Ascending;
    }
}
