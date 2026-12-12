<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use LogicException;
use Trama\Screen\Screen;

/**
 * A text in so many lines at most, by screen. The component keeps it in its
 * property $lines, a ByScreen of its numbers of lines, null for no limit.
 */
trait ClampsLines
{
    /**
     * The text in so many lines at most: past the last one it is cut with an
     * ellipsis, and the whole text is in its title. The text reduced, never
     * a height fixed. From that screen up, or on every screen with no screen;
     * written several times, the widest screen that applies wins.
     */
    public function lineClamp(int $lines, ?Screen $from = null): static
    {
        if ($lines < 1) {
            throw new LogicException("A text is shown in at least 1 line, and was given {$lines}.");
        }

        return clone ($this, ['lines' => $this->lines->at($lines, $from)]);
    }
}
