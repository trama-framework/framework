<?php

namespace Trama\Inherited\Support\View\Components\Contracts;

interface HasColor
{
    /**
     * @param  array<int, string>  $color
     * @return array<string, int>
     */
    public function getColorMap(array $color): array;
}
