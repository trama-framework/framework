<?php

declare(strict_types=1);

namespace Trama\Screen\Part;

use Closure;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSet;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;

/**
 * An icon with its style: of a component that has a fixed place for it, or
 * of an icon piece.
 *
 * @internal Written with icon() on the component, or by the icon piece.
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
     * @param  ?Closure(IconStyle): IconStyle  $style
     */
    public static function of(IconSet $icon, ?Closure $style): self
    {
        return new self($icon, Styled::by($style, new IconStyle, 'icon()'));
    }

    /**
     * The icon, at the size of its style or, with none, of its place, in the
     * colour of its style or of what holds it. The drawing it is made from is
     * the one of its size on every screen; a size from a screen scales it.
     */
    public function html(Size $placeSize, string $class = ''): string
    {
        $size = $this->style->size->base ?? $placeSize;
        $drawing = match ($size) {
            Size::Small => IconSize::Small,
            Size::Medium => IconSize::Medium,
            Size::Large, Size::ExtraLarge => IconSize::Large,
        };
        $icon = new IconRenderer()->render($this->icon, $drawing, $class)->toHtml();
        $classes = trim(StyleClasses::color($this->style->color).' '.StyleClasses::iconSize($this->style->size));

        return $classes === '' ? $icon : '<span class="'.$classes.'">'.$icon.'</span>';
    }
}
