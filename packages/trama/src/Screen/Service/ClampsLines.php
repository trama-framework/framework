<?php

declare(strict_types=1);

namespace Trama\Screen\Service;

use LogicException;

/**
 * A text in so many lines at most. The component keeps it in its property
 * $lines.
 */
trait ClampsLines
{
    /**
     * The text in so many lines at most: past the last one it is cut with an
     * ellipsis, and the whole text is in its title. The text reduced, never
     * a height fixed.
     */
    public function lineClamp(int $lines): static
    {
        if ($lines < 1) {
            throw new LogicException("A text is shown in at least 1 line, and was given {$lines}.");
        }

        return clone ($this, ['lines' => $lines]);
    }
}
