<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Illuminate\Contracts\Support\Htmlable;
use Trama\Screen\Panel\Panel;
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
     * @param  class-string<Panel>  $panelClass  the panel the gallery is opened in
     * @param  ?Htmlable  $footer  what the plugins of the panel show at the foot of the page, drawn when the shell gets there
     */
    public function __construct(
        public PanelShellData $shell,
        public array $sections,
        public string $story,
        public string $panelClass,
        public ?Htmlable $footer = null,
    ) {}
}
