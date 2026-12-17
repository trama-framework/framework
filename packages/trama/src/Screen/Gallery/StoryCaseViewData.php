<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;

/**
 * One state of a component, as the view of a story receives it: its name,
 * the component drawn, the code that draws it, already coloured, and whether
 * its pictures are kept waiting for their file, to show their skeleton.
 *
 * @internal
 */
final readonly class StoryCaseViewData
{
    public function __construct(
        public string $name,
        public View|Htmlable $component,
        public HtmlString $code,
        public bool $waiting = false,
    ) {}
}
