<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;

/**
 * What the view of the blocks of a page receives for a stack: its blocks,
 * one under the other, with no box.
 *
 * @internal
 */
final readonly class StackViewData
{
    /**
     * @param  list<BlockViewData|GridViewData|SectionViewData|StackViewData|Htmlable>  $blocks
     */
    public function __construct(public array $blocks) {}
}
