<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

/**
 * A block that loads when it is seen, unless it comes with its page: a
 * table, a display, and the organisers around them, for which it holds for
 * everything inside. The block keeps it in its property $comesWithPage.
 */
trait ComesWithPage
{
    /**
     * The same block, ready with its page, in the answer of the page. Every
     * other block appears with its skeleton and loads when it enters the
     * visible area, in a request of its own. For a page that must be whole at
     * once. On an organiser, everything inside comes with the page.
     */
    public function withPage(): static
    {
        return clone ($this, ['comesWithPage' => true]);
    }
}
