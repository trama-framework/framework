<?php

declare(strict_types=1);

namespace Trama\Screen;

/**
 * The key of a case of an enum of Trama, as the classes of the stylesheet
 * and the screens name it: the name of the case in lower case, a dash between
 * its words. ExtraLarge is "extra-large", Center is "center". It is the one
 * way a case becomes a part of a class.
 */
trait KeyFromName
{
    /** The name of the case in lower case, a dash between its words. */
    public function key(): string
    {
        return strtolower((string) preg_replace('/(?<=[a-z])(?=[A-Z])/', '-', $this->name));
    }
}
