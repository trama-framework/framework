<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\Service\StyleClasses;

/**
 * What a piece draws in the place of what is missing: a short dash, and for
 * a screen reader, a word that says there is none.
 *
 * @internal
 */
final readonly class Missing
{
    /** The short dash, hidden from a screen reader, which hears the word that says there is none. */
    public static function html(): string
    {
        return '<span aria-hidden="true">'.e(self::dash()).'</span><span class="fi-sr-only">'.e(self::text('missing_label')).'</span>';
    }

    /** The short dash alone, where only a text is drawn: the label of an option of a select. */
    public static function dash(): string
    {
        return self::text('missing');
    }

    /** The short dash, muted, where it stands among other things: in a cell, in the place of a badge. */
    public static function muted(): string
    {
        return '<span class="'.self::mutedClasses().'">'.self::html().'</span>';
    }

    /** The class of the colour of what is missing: muted, the dash says nothing. */
    public static function mutedClasses(): string
    {
        /** @var ByScreen<?Color> $muted */
        $muted = new ByScreen(Color::Muted);

        return StyleClasses::color($muted);
    }

    /** Whether a text is missing: null or empty. */
    public static function is(?string $text): bool
    {
        return $text === null || $text === '';
    }

    private static function text(string $key): string
    {
        $text = __("trama::display.{$key}");

        return is_string($text) ? $text : $key;
    }
}
