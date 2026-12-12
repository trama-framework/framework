<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

/**
 * What a piece draws in the place of what is missing: a short dash, and for
 * a screen reader, a word that says there is none.
 *
 * @internal
 */
final readonly class Missing
{
    public static function html(): string
    {
        return '<span aria-hidden="true">'.e(self::text('missing')).'</span><span class="fi-sr-only">'.e(self::text('missing_label')).'</span>';
    }

    /** Whether a text is missing: null or empty. */
    public static function is(?string $text): bool
    {
        return $text === null || $text === '';
    }

    public static function text(string $key): string
    {
        $text = __("trama::display.{$key}");

        return is_string($text) ? $text : $key;
    }
}
