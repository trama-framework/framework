<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

/**
 * A date written relative to now, for the pieces and the columns of a date
 * and of a date and time. The component keeps it in its property
 * $isRelative.
 */
trait RelativeToNow
{
    /**
     * The date relative to now, in the language of the application, such
     * as "1 day ago" or "in 2 hours", and a day as "today", "yesterday" or
     * "3 days ago". The whole date stays on the pointer, and is read by a
     * screen reader. It is worked out when the page is drawn, and does not
     * change while the page is open.
     */
    public function relative(): static
    {
        return clone ($this, ['isRelative' => true]);
    }
}
