<?php

declare(strict_types=1);

namespace Trama\Screen\Plugin;

use Closure;
use Illuminate\Contracts\Support\Htmlable;

/**
 * What the plugins of a panel draw at the foot of a page, drawn only when the
 * shell gets to its foot: by then the blocks of the page have done their
 * work, and the record of the request has it.
 *
 * @internal
 */
final readonly class PendingFooters implements Htmlable
{
    /**
     * @param  Closure(): string  $draw
     */
    public function __construct(private Closure $draw) {}

    public function toHtml(): string
    {
        return ($this->draw)();
    }
}
