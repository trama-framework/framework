<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use LogicException;
use Trama\Screen\ByScreen;
use Trama\Screen\Page\BlockViewData;
use Trama\Screen\Page\ContainerViewData;
use Trama\Screen\Page\GridViewData;
use Trama\Screen\Page\SectionViewData;
use Trama\Screen\Part\HasTitle;
use Trama\Screen\Part\Title;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\VerticalAlignment;

/**
 * Items in a box, one under the other: blocks on a page, pieces in a display
 * and in a cell. It has a head with its title only when title() is written.
 */
final readonly class SectionBlock extends Block implements Piece
{
    use AlignsInHeight;
    use HasTitle;

    /** @var ByScreen<VerticalAlignment> where what it holds stands in the height it has left */
    public ByScreen $verticalAlignment;

    /**
     * @internal A project builds a section with the factory of its place: section().
     *
     * @param  list<mixed>  $items  at least one: blocks on a page, pieces in a display and in a cell
     * @param  bool  $comesWithPage  whether everything inside is ready with the page
     * @param  bool  $isFlush  whether its blocks fill its body from edge to edge
     * @param  ?Title  $title  its title, or null for a section with no head
     */
    public function __construct(
        public array $items,
        public bool $comesWithPage = false,
        public bool $isFlush = false,
        public ?Title $title = null,
    ) {
        /** @var ByScreen<VerticalAlignment> $alignment */
        $alignment = new ByScreen(VerticalAlignment::Top);
        $this->verticalAlignment = $alignment;
    }

    /**
     * The blocks fill the body of the section from edge to edge: no padding
     * around them, and no frame and no corners of their own. With more than
     * one block, a line parts them. For blocks that have a frame of their
     * own, a table and a display. Inside a display, where a section holds
     * pieces and they have no frame, it is refused.
     */
    public function flush(): self
    {
        return clone ($this, ['isFlush' => true]);
    }

    public function withPage(): static
    {
        return clone ($this, ['comesWithPage' => true]);
    }

    /**
     * What the view of the blocks receives for the section.
     *
     * @internal
     *
     * @param  list<mixed>  $drawn  what each item draws, in the order of the items
     */
    public function viewData(array $drawn): SectionViewData
    {
        /** @var list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|Htmlable> $drawn */
        return new SectionViewData($this->title?->viewData(), $drawn, $this->isFlush, StyleClasses::verticalAlignment($this->verticalAlignment));
    }

    /**
     * The section in a cell, where it holds pieces only, drawn as a page
     * draws a section.
     */
    public function draw(): string
    {
        $drawn = [];

        foreach ($this->items as $position => $item) {
            if (! $item instanceof Piece) {
                throw new LogicException("A section of a cell has, at position {$position}, ".(is_string($item) ? 'a string' : 'a '.get_debug_type($item)).', which is not a piece. In a cell, a section holds pieces only: write $cell->text(...) for a text.');
            }

            $drawn[] = new HtmlString($item->draw());
        }

        /** @var view-string $view */
        $view = 'trama::page.blocks';

        return view($view, ['blocks' => [$this->viewData($drawn)]])->render();
    }
}
