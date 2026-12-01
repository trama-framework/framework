<?php

namespace Trama\Inherited\Support\View\Components;

use Trama\Inherited\Support\View\Components\Contracts\HasColor;
use Trama\Inherited\Support\View\Components\Contracts\HasDefaultGrayColor;

class CalloutComponent implements HasColor, HasDefaultGrayColor
{
    /**
     * @param  array<int, string>  $color
     * @return array<string, int>
     */
    public function getColorMap(array $color): array
    {
        return [];
    }
}
