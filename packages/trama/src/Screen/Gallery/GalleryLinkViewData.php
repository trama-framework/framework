<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

/**
 * @internal
 */
final readonly class GalleryLinkViewData
{
    public function __construct(
        public string $title,
        public string $url,
        public bool $current,
    ) {}
}
