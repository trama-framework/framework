<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * A screen: the width of the window, from which an option of how something
 * looks holds, as in Filament. Its sizes are the screens of Tailwind.
 */
enum Screen
{
    use KeyFromName;

    /** From 40rem (640px). */
    case Small;

    /** From 48rem (768px): where the columns of a page sat side by side. */
    case Medium;

    /** From 64rem (1024px). */
    case Large;

    /** From 80rem (1280px). */
    case ExtraLarge;
}
