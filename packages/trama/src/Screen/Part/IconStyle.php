<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Trama\Screen\Color;
use Trama\Screen\Service\HasColor;

/**
 * How the icon of a component is drawn, where the component has a fixed
 * place for it: a badge, a label, a title. By default it has the colour of
 * what holds it.
 */
final readonly class IconStyle
{
    use HasColor;

    /** @internal A project receives a style in the function of icon(). */
    public function __construct(public ?Color $color = null) {}
}
