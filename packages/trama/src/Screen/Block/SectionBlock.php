<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use LogicException;
use Trama\Answered;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\HorizontalAlignment;
use Trama\Screen\Page\BlockViewData;
use Trama\Screen\Page\ContainerViewData;
use Trama\Screen\Page\GridViewData;
use Trama\Screen\Page\SectionViewData;
use Trama\Screen\Part\HasTitle;
use Trama\Screen\Part\Title;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Service\AlignsInHeight;
use Trama\Screen\Service\HasGap;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Service\StylesText;
use Trama\Screen\Size;
use Trama\Screen\VerticalAlignment;
use Trama\Screen\Weight;

/**
 * Items in a box, one under the other: blocks on a page, pieces in a display
 * and in a cell. It has a head with its title only when title() is written.
 *
 * horizontalAlignment() places each item across its body and sets the
 * alignment of its text, as a grid of one column does: at the center or at
 * the right an item is as wide as what it holds, in a flush() section too,
 * and never wider than the body; at the left, or with none written, it
 * fills the body. An item that says its own stands at that side.
 */
final readonly class SectionBlock extends Block implements Piece
{
    use AlignsInHeight;
    use ComesWithPage;
    use HasGap;
    use HasTitle;
    use StylesText;

    /** @var ByScreen<VerticalAlignment> where what it holds stands in the height it has left */
    public ByScreen $verticalAlignment;

    /** @var ByScreen<?Size> the space between what it holds; null is its own */
    public ByScreen $gap;

    /** @var ByScreen<?Size> the size of the text of what it holds, which inherits it; null is the one of its place */
    public ByScreen $size;

    /** @var ByScreen<?Color> the colour of the text of what it holds, which inherits it; null is the one of its place */
    public ByScreen $color;

    /** @var ByScreen<?Weight> the weight of the text of what it holds, which inherits it; null is the one of its place */
    public ByScreen $weight;

    /** @var ByScreen<?HorizontalAlignment> where each item stands across its body, and the alignment of its text, which the text of its items inherits; null fills the body, with the alignment of its place */
    public ByScreen $horizontalAlignment;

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
        /** @var ByScreen<?Size> $gap */
        $gap = new ByScreen(null);
        $this->gap = $gap;
        /** @var ByScreen<?Size> $textSize */
        $textSize = new ByScreen(null);
        /** @var ByScreen<?Color> $textColor */
        $textColor = new ByScreen(null);
        /** @var ByScreen<?Weight> $textWeight */
        $textWeight = new ByScreen(null);
        $this->size = $textSize;
        $this->color = $textColor;
        $this->weight = $textWeight;
        /** @var ByScreen<?HorizontalAlignment> $across */
        $across = new ByScreen(null);
        $this->horizontalAlignment = $across;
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
        return new SectionViewData($this->title?->viewData(), $drawn, $this->isFlush, StyleClasses::verticalAlignment($this->verticalAlignment), trim(StyleClasses::gap($this->gap).' '.$this->textClasses()));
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
                throw new LogicException("A section of a cell has, at position {$position}, ".Answered::describe($item).', which is not a piece. In a cell, a section holds pieces only: write $cell->text(...) for a text.');
            }

            $drawn[] = new HtmlString($item->draw());
        }

        /** @var view-string $view */
        $view = 'trama::page.blocks';

        return view($view, ['blocks' => [$this->viewData($drawn)]])->render();
    }
}
