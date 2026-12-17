<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Illuminate\Contracts\View\View;
use LogicException;
use ReflectionFunction;
use Trama\Answered;
use Trama\Data\Api\NotFoundException;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Page\Page;
use Trama\Screen\Panel\Panel;
use Trama\Screen\Table\EmptyState;
use Trama\Screen\Table\EmptyStateFactory;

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

    private DisplayRenderer $displays;

    public function booted(DisplayRenderer $displays): void
    {
        $this->displays = $displays;
    }

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  int  $position  its place among the blocks of its page that draw something
     * @param  string  $pageRoute  for a display that loads apart, the route its page was drawn on
     * @param  array<array-key, mixed>  $routeValues  the values of the address of the page, by their names
     * @param  string  $reference  the key of the reference it shares with other blocks, or the empty text
     * @param  bool  $waiting  whether it waits, as its skeleton, for its reference to be seen
     * @param  string  $layer  OVER on a page opened over another, the empty text otherwise
     * @param  int  $opener  on a page opened over another, the place of the block under it that opened it
     */
    public function mount(string $panelClass, string $pageClass, int $position, string $pageRoute = '', array $routeValues = [], string $reference = '', bool $waiting = false, string $layer = '', int $opener = -1): void
    {
        $this->enter($panelClass, $pageClass, $position, $pageRoute, $routeValues, $reference, $waiting, $layer, $opener);
    }

    /**
     * The labels of the display, laid out as they will be, and a grey bar for
     * each value: its function is called with no record.
     */
    protected function skeleton(array $params, string $loading): View
    {
        return $this->displays->block($this->block(), null, $this->pageClass, $loading);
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

        return $this->displays->block($block, $record, $this->pageClass);
    }

    /**
     * The empty state the page wrote for a display whose record is not
     * there, drawn in the place of the display.
     */
    private function empty(Closure $emptyState): View
    {
        $written = $emptyState(new EmptyStateFactory, $this->context());

        if (! $written instanceof EmptyState) {
            throw Answered::refusal("A display of the page [{$this->pageClass}] has an empty state whose function", 'an empty state', $written, 'It answers $emptyState->title(...).');
        }

        return $this->make(BlockState::class)->empty($written);
    }

    /** The page of a display that says no record. Until a page has a record of its own, it has none to show. */
    public static function hasNoRecord(string $pageClass): LogicException
    {
        return new LogicException("The page [{$pageClass}] has a display with no record(). A page has no record of its own yet: write ->record(SourceClass::class, \$id) on the display, to say which record it shows.");
    }

    /** The display this block is, asked of its page. */
    private function block(): DisplayBlock
    {
        $block = $this->blockOfThePage();

        if (! $block instanceof DisplayBlock) {
            throw new LogicException("The page [{$this->pageClass}] has no display at the place [{$this->position}] of its blocks any more.");
        }

        return $block;
    }
}
