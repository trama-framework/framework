<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Icons;

use Trama\Screen\Icon\IconSet;
use Trama\Screen\Icon\IconSize;

/** The icons of a project, with one drawing for each icon: the size it is asked for is ignored. */
enum AcmeIcon: string implements IconSet
{
    case Loom = 'loom';
    case Lost = 'lost';

    public function svgPath(IconSize $size): string
    {
        return __DIR__."/{$this->value}.svg";
    }
}
