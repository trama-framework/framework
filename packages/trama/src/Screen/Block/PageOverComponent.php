<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use LogicException;
use Trama\Screen\Page\Page;
use Trama\Screen\Page\PageBlocks;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Panel\Panel;

/**
 * A page opened over another, in a modal or in a panel that slides in from
 * the side: the same page class, with its title and its blocks, each a
 * component of its own that loads apart as on a page. It is guarded by the
 * middleware of the page it opens, as each of its blocks is.
 *
 * Its blocks are of another layer than the page under it: the events of one
 * never reach the other. What they do reloads, with them, the block under it
 * that opened it. The address of the browser stays the one of the page under
 * it; the page itself is a link in its head.
 *
 * @internal
 */
final class PageOverComponent extends BlockComponent
{
    public const string NAME = 'trama-page-over';

    /** Whether it slides in from the side, or is a modal. */
    #[Locked]
    public bool $slideOver = false;

    /** The address of the page itself, from the root of the site: a link in its head. */
    #[Locked]
    public string $address = '';

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  array<array-key, mixed>  $routeValues  the values of the address of the page, by their names
     * @param  int  $opener  the place of the block of the page under it that opened it
     */
    public function mount(string $panelClass, string $pageClass, array $routeValues, bool $slideOver, int $opener, string $address): void
    {
        $this->slideOver = $slideOver;
        $this->address = $address;

        $this->enter($panelClass, $pageClass, -1, '', $routeValues, '', false, self::OVER, $opener);
    }

    /** In the record, it is known by the page it opens. */
    protected function recordedAs(): string
    {
        return $this->pageClass.'::over';
    }

    /** It never loads apart: its blocks do. */
    protected function skeleton(array $params, string $loading): View
    {
        return $this->draw();
    }

    protected function draw(): View
    {
        $pageClass = $this->pageClass;

        if (! is_subclass_of($pageClass, Page::class)) {
            throw new LogicException('A page opened over another was started without its page.');
        }

        $page = $this->make($pageClass);
        $context = $this->context();
        $placed = $page->blocks(new BlockFactory, $context);

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::page.over';

        return view($view, [
            'title' => $page->title($context),
            'slideOver' => $this->slideOver,
            'address' => $this->address,
            'blocks' => $this->make(PageBlocks::class)->of(
                $placed,
                $this->make(PageLayout::class)->leaves($placed, $pageClass),
                $this->panelOfTheBlock(),
                $pageClass,
                $this->routeValues,
                $this->pageRoute,
                [],
                self::OVER,
                $this->opener,
            ),
        ]);
    }
}
