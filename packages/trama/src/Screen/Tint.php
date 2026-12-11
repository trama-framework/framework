<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * The name of a colour of a text in the stylesheet, the shade the theme gives
 * the meaning, in light and in dark: of a value of a display and of a cell.
 *
 * @internal
 */
final readonly class Tint
{
    public static function classOf(Color $color): string
    {
        return 'trama-display-color-'.match ($color) {
            Color::Default => 'default',
            Color::Muted => 'muted',
            Color::Primary => 'primary',
            Color::Success => 'success',
            Color::Warning => 'warning',
            Color::Danger => 'danger',
            Color::Info => 'info',
        };
    }
}
