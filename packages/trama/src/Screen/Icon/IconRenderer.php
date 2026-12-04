<?php

declare(strict_types=1);

namespace Trama\Screen\Icon;

use Illuminate\Support\HtmlString;
use LogicException;
use UnitEnum;

/**
 * Draws an icon: reads its SVG file and writes it into the page, with the
 * classes the styles expect.
 *
 * @internal
 */
final readonly class IconRenderer
{
    /**
     * @param  string  $class  the classes of the place the icon is drawn in, after the ones every icon has
     */
    public function render(IconSet $icon, IconSize $size, string $class = ''): HtmlString
    {
        $path = $icon->svgPath($size);
        $svg = is_file($path) ? trim((string) file_get_contents($path)) : '';

        if (! str_starts_with($svg, '<svg')) {
            throw new LogicException(sprintf(
                'The icon [%s] has no SVG file at [%s]. For this size, its svgPath() has to return the full path of a file that starts with <svg.',
                $icon instanceof UnitEnum ? $icon::class.'::'.$icon->name : $icon::class,
                $path,
            ));
        }

        // The names the inherited styles give to these three sizes.
        $sizeClass = match ($size) {
            IconSize::Large => 'fi-size-lg',
            IconSize::Medium => 'fi-size-md',
            IconSize::Small => 'fi-size-sm',
        };

        return new HtmlString('<svg class="'.e(trim("fi-icon {$sizeClass} {$class}")).'" aria-hidden="true"'.substr($svg, 4));
    }
}
