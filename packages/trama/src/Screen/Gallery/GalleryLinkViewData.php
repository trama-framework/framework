<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

final readonly class GalleryLinkViewData
{
    public function __construct(
        public string $title,
        public string $url,
        public bool $current,
    ) {}
}
