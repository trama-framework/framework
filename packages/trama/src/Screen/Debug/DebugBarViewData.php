<?php

declare(strict_types=1);

namespace Trama\Screen\Debug;

use Illuminate\Support\HtmlString;

/**
 * What the view of the debug bar receives: the entry of the page that
 * opened, and the way to the gallery.
 *
 * @internal
 */
final readonly class DebugBarViewData
{
    /**
     * @param  ?string  $galleryUrl  null when the panel has no gallery
     * @param  int  $keptUpdates  how many updates of blocks the page keeps before the oldest leave it
     */
    public function __construct(
        public DebugEntryViewData $entry,
        public ?string $galleryUrl,
        public HtmlString $icon,
        public HtmlString $openIcon,
        public int $keptUpdates,
        public HtmlString $foldIcon,
        public HtmlString $unfoldIcon,
        public HtmlString $closeIcon,
    ) {}
}
