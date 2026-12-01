<?php

namespace Trama\Inherited\Support\Contracts;

use Trama\Inherited\Support\Enums\IconSize;

interface ScalableIcon
{
    public function getIconForSize(IconSize $size): string;
}
