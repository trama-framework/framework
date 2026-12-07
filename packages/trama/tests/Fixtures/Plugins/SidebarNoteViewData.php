<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Plugins;

/** What the view of a note at the foot of the sidebar receives. */
final readonly class SidebarNoteViewData
{
    public function __construct(
        public string $text,
    ) {}
}
