<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSet;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Service\StyleClasses;

/**
 * The icon of a component that has a fixed place for it, with its style.
 *
 * @internal Written with icon() on the component.
 */
final readonly class IconPart
{
    public function __construct(
        public IconSet $icon,
        public IconStyle $style = new IconStyle,
    ) {}

    /**
     * The icon of a component, its style given by the function, which
     * receives the style and answers it changed.
     *
     * @param  ?\Closure(IconStyle): IconStyle  $style
     */
    public static function of(IconSet $icon, ?\Closure $style): self
    {
        return new self($icon, Styled::by($style, new IconStyle, 'icon()'));
    }

    /** The icon, at this size, in the colour of its style or of what holds it. */
    public function html(IconSize $size, string $class = ''): string
    {
        $icon = new IconRenderer()->render($this->icon, $size, $class)->toHtml();
        $color = StyleClasses::color($this->style->color);

        return $color === '' ? $icon : '<span class="'.$color.'">'.$icon.'</span>';
    }
}
