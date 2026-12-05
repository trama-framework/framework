<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Support\HtmlString;

/**
 * What the view of a refused block receives: the icon it shows. The text is
 * one of the texts of Trama.
 *
 * @internal
 */
final readonly class RefusedBlockViewData
{
    public function __construct(public HtmlString $icon) {}
}
