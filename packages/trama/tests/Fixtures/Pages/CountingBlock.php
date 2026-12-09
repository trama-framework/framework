<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Pages;

use Illuminate\Contracts\View\View;
use Trama\Screen\Block\BlockComponent;

/** A block with something the browser can call, to see what runs and what does not. */
final class CountingBlock extends BlockComponent
{
    public int $count = 0;

    public function mount(string $panelClass, string $pageClass): void
    {
        $this->enter($panelClass, $pageClass);
    }

    public function add(): void
    {
        $this->count++;
    }

    protected function skeleton(array $params, string $loading): View
    {
        return view()->file(__DIR__.'/counting-block.blade.php', ['count' => 0]);
    }

    protected function draw(): View
    {
        return view()->file(__DIR__.'/counting-block.blade.php', ['count' => $this->count]);
    }
}
