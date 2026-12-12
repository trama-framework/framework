<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * What the colour of something means. It is of Trama as a whole: any
 * component that has a colour takes one of these. The theme says which shade
 * each one is, in light and in dark.
 */
enum Color
{
    use KeyFromName;

    /** The colour of the text of the panel. The default. */
    case Default;

    /** Less in sight than the rest. */
    case Muted;

    /** The colour of the panel itself. */
    case Primary;

    case Success;

    case Warning;

    case Danger;

    case Info;
}
