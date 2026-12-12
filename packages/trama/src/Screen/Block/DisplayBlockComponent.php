<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use LogicException;
use ReflectionFunction;
use Trama\Data\Api\NotFoundException;
use Trama\Screen\Display\DisplayContent;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Page\Page;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;
use Trama\Screen\Table\EmptyStateViewData;

/**
 * The block that shows a display: it finds its record through its source and
 * draws the values the page writes of it.
 *
 * Its state is where it is: the panel, the page, the route and its place
 * among the blocks of the page. The values are a function of the page, so
 * they are asked of the page again each time the block is drawn, with the
 * record read again. Nothing of a record is kept.
 *
 * @internal
 */
final class DisplayBlockComponent extends BlockComponent
{
    public const string NAME = 'trama-display-block';

    /** Its place among the blocks of its page that draw something, counted depth first, the first being 0. */
    #[Locked]
    public int $position = 0;

    private DisplayRenderer $displays;

    private DisplayContent $content;

    public function booted(DisplayRenderer $displays, DisplayContent $content): void
    {
        $this->displays = $displays;
        $this->content = $content;
    }

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  string  $pageRoute  for a display that loads apart, the route its page was drawn on
     * @param  array<array-key, mixed>  $routeValues  the values of the address of the page, by their names
     * @param  string  $reference  the key of the reference it shares with other blocks, or the empty text
     * @param  bool  $waiting  whether it waits, as its skeleton, for its reference to be seen
     */
    public function mount(string $panelClass, string $pageClass, int $position, string $pageRoute = '', array $routeValues = [], string $reference = '', bool $waiting = false): void
    {
        $this->position = $position;
        $this->routeValues = self::valuesOfTheAddress($routeValues);
        $this->reference = $reference;
        $this->waiting = $waiting;

        $this->enter($panelClass, $pageClass, $pageRoute);
    }

    /**
     * The labels of the display, laid out as they will be, and a grey bar for
     * each value: its function is called with no record.
     */
    protected function skeleton(array $params, string $loading): View
    {
        $position = $params['position'] ?? null;
        $this->position = is_int($position) ? $position : 0;

        $block = $this->block();

        return $this->displays->skeleton($this->content->of(($block->values)(new DisplayFactory, null), $this->pageClass), $loading, $block->verticalAlignment);
    }

    protected function skeletonParams(): array
    {
        return ['position' => $this->position];
    }

    /**
     * Refuses a display that loads when it is seen whose function does not
     * take null for its record: its skeleton is drawn by calling it with
     * null. Asked while the page opens, before any block is drawn.
     */
    public static function checkItTakesNoRecord(DisplayBlock $block, string $pageClass): void
    {
        $record = new ReflectionFunction($block->values)->getParameters()[1] ?? null;
        $type = $record?->getType();

        if ($type === null || $type->allowsNull()) {
            return;
        }

        throw new LogicException("The page [{$pageClass}] has a display whose function does not take null for its record. A display loads when it is seen, and its skeleton is drawn meanwhile by calling it with null: type the record ?{$type} and read it with ?->, or write ->withPage() on the display for it to come ready with its page.");
    }

    /** In the record, a display is known by its page and its place there. */
    protected function recordedAs(): string
    {
        return $this->pageClass.'::display('.$this->position.')';
    }

    protected function draw(): View
    {
        $block = $this->block();

        if ($block->reference === null) {
            throw self::hasNoRecord($this->pageClass);
        }

        try {
            // Read once in this request for every block of the reference that loads here.
            $record = $this->recordOf($block->reference);
        } catch (NotFoundException $notFound) {
            // A record that is not there is shown as the page says, when it says: otherwise the block fails.
            if ($block->emptyState === null) {
                throw $notFound;
            }

            return $this->empty($block->emptyState);
        }

        return $this->displays->render($this->content->of(($block->values)(new DisplayFactory, $record), $this->pageClass), alignment: $block->verticalAlignment);
    }

    /**
     * The empty state the page wrote for a display whose record is not
     * there, drawn in the place of the display.
     */
    private function empty(Closure $emptyState): View
    {
        $written = $emptyState(new EmptyStateFactory, $this->context());

        if (! $written instanceof EmptyState) {
            throw new LogicException("A display of the page [{$this->pageClass}] has an empty state whose function answered something that is not an empty state: a ".get_debug_type($written).'. It answers $emptyState->title(...).');
        }

        /** @var view-string $view */
        $view = 'trama::block.empty';

        return view($view, ['data' => new EmptyStateViewData(
            title: $written->title,
            description: $written->description,
            icon: $written->icon === null ? null : $this->make(IconRenderer::class)->render($written->icon, IconSize::Large),
        )]);
    }

    /** The page of a display that says no record. Until a page has a record of its own, it has none to show. */
    public static function hasNoRecord(string $pageClass): LogicException
    {
        return new LogicException("The page [{$pageClass}] has a display with no record(). A page has no record of its own yet: write ->record(SourceClass::class, \$id) on the display, to say which record it shows.");
    }

    /** The display this block is, asked of its page again. */
    private function block(): DisplayBlock
    {
        if (! is_subclass_of($this->pageClass, Page::class)) {
            throw new LogicException('A display was started without the page it belongs to.');
        }

        $page = $this->make($this->pageClass);
        $block = $this->make(PageLayout::class)->leaves($page->blocks(new BlockFactory, $this->context()), $this->pageClass)[$this->position] ?? null;

        if (! $block instanceof DisplayBlock) {
            throw new LogicException("The page [{$this->pageClass}] has no display at the place [{$this->position}] of its blocks any more.");
        }

        return $block;
    }
}
