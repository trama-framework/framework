<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/** Where an affix stands inside the box of a field: before the value, or after it. */
enum AffixPosition
{
    case Prefix;

    case Suffix;
}
