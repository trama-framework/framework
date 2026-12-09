<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use LogicException;
use ReflectionFunction;
use Trama\Data\Criteria;
use Trama\Data\Model;
use Trama\Data\Session;
use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Display\DisplayRenderer;
use Trama\Screen\Display\DisplayValue;
use Trama\Screen\Page\Page;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Panel\Panel;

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

    public function booted(DisplayRenderer $displays): void
    {
        $this->displays = $displays;
    }

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  string  $pageRoute  for a display that loads apart, the route its page was drawn on
     */
    public function mount(string $panelClass, string $pageClass, int $position, string $pageRoute = ''): void
    {
        $this->position = $position;

        $this->enter($panelClass, $pageClass, $pageRoute);
    }

    /**
     * The labels of the display, and a grey bar for each value: its function
     * is called with no record.
     */
    protected function skeleton(array $params, string $loading): View
    {
        $position = $params['position'] ?? null;
        $this->position = is_int($position) ? $position : 0;

        return $this->displays->skeleton($this->valuesOf(($this->block()->values)(new DisplayFactory, null)), $loading);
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
        $sourceClass = $block->sourceClass;
        $id = $block->id;

        if ($sourceClass === null || $id === null) {
            throw self::hasNoRecord($this->pageClass);
        }

        /** @var Model $record */
        $record = $this->ask(fn (?Session $session): Model => $this->source($sourceClass, $session)->find($id, new Criteria));

        return $this->displays->render($this->valuesOf(($block->values)(new DisplayFactory, $record)));
    }

    /**
     * What the function of the display answered, when it is a list of values.
     * The function is code of a project: what it answers is checked here.
     *
     * @return list<DisplayValue>
     */
    private function valuesOf(mixed $answered): array
    {
        $values = [];

        foreach (is_array($answered) ? $answered : [null] as $value) {
            if (! $value instanceof DisplayValue) {
                throw new LogicException("A display of the page [{$this->pageClass}] answered something that is not a list of values. Its function returns [\$display->value(...), ...].");
            }

            $values[] = $value;
        }

        return $values;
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
