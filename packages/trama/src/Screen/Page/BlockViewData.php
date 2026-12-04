<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

/**
 * One block of a page, as the view of the page receives it: the component
 * that draws it and what that component starts with.
 *
 * @internal
 */
final readonly class BlockViewData
{
    /**
     * @param  array<string, string>  $parameters
     * @param  string  $key  tells the blocks of one page apart
     */
    public function __construct(
        public string $component,
        public array $parameters,
        public string $key,
    ) {}
}
