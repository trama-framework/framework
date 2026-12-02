<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Trama\Screen\Panel\PanelShellData;

/**
 * What the page of the gallery receives: the shell of the panel, the
 * navigation of the gallery and the story to show.
 *
 * @internal
 */
final readonly class GalleryPageData
{
    /**
     * @param  array<string, list<GalleryLinkViewData>>  $sections  the links of each section, by its title
     */
    public function __construct(
        public PanelShellData $shell,
        public array $sections,
        public string $story,
    ) {}
}
