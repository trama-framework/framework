<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;

/**
 * One state of a component, as the view of a story receives it: its name,
 * the component drawn, and the code that draws it, already coloured.
 *
 * @internal
 */
final readonly class StoryCaseViewData
{
    public function __construct(
        public string $name,
        public View $component,
        public HtmlString $code,
    ) {}
}
