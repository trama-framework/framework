<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * The name of the colour of a badge in the stylesheet: a badge is a short
 * text in a small rounded label, on a background of its colour, whose shades
 * the theme gives in light and in dark.
 *
 * @internal
 */
final readonly class Badge
{
    public static function classOf(Color $color): string
    {
        return 'trama-badge trama-badge-'.match ($color) {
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
