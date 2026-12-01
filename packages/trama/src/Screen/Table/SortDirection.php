<?php

declare(strict_types=1);

namespace Trama\Screen\Table;

enum SortDirection
{
    case Ascending;
    case Descending;

    public function opposite(): self
    {
        return $this === self::Ascending ? self::Descending : self::Ascending;
    }
}
