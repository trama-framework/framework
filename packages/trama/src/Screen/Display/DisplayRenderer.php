<?php

declare(strict_types=1);

namespace Trama\Screen\Display;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Trama\Data\Model;
use Trama\Screen\Block\DisplayBlock;
use Trama\Screen\Page\ContainerViewData;
use Trama\Screen\Page\GridViewData;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Page\SectionViewData;
use Trama\Screen\Page\TabsViewData;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Part\LabelledView;
use Trama\Screen\Piece\MarkdownPiece;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\Place;
use Trama\Screen\Piece\Places;
use Trama\Screen\Service\StyleClasses;

/**
 * Draws the pieces of a display, one under the other, and its sections,
 * rows and stacks with the views a page draws them with: builds what its
 * view receives and hands it over as $data. A piece with a label is drawn
 * with it, as in every place. It draws no frame: a section is the box.
 *
 * @internal
 */
final readonly class DisplayRenderer
{
    public function __construct(
        private Factory $view,
        private PageLayout $layout,
        private DisplayContent $content,
    ) {}

    /**
     * A display block: its function called with its record, and what it
     * answered checked and drawn. With $loading, its skeleton: the function
     * is called with no record.
     *
     * @param  ?string  $loading  for a skeleton, what a screen reader hears while the display loads
     */
    public function block(DisplayBlock $block, ?Model $record, string $pageClass, ?string $loading = null): View
    {
        $content = $this->content->of(($block->values)(new DisplayFactory, $loading === null ? $record : null), $pageClass);

        return $loading === null ? $this->render($content, block: $block) : $this->skeleton($content, $loading, $block);
    }

    /**
     * The skeleton of a display that loads apart: what its function gave
     * with no record, laid out as it will be, each label as it will be and,
     * in the place of each piece with a label and of each text, a grey bar.
     *
     * @param  list<Piece>  $content  checked already
     * @param  ?DisplayBlock  $block  the block it draws, for how it lays out what it holds; null for none said
     */
    public function skeleton(array $content, string $loading, ?DisplayBlock $block = null): View
    {
        return $this->render($content, $loading, $block);
    }

    /**
     * @param  list<Piece>  $content  checked already
     * @param  ?string  $loading  for a skeleton, what a screen reader hears while the display loads
     * @param  ?DisplayBlock  $block  the block it draws, for how it lays out what it holds: where it stands in the height left, the gap; null for none said
     */
    public function render(array $content, ?string $loading = null, ?DisplayBlock $block = null): View
    {
        /** @var view-string $view */
        $view = 'trama::display.index';

        return $this->view->make($view, ['data' => new DisplayViewData(
            content: $this->placed($content, $loading !== null),
            loading: $loading,
            verticalAlignment: $block === null ? '' : StyleClasses::verticalAlignment($block->verticalAlignment),
            gap: $block === null ? '' : StyleClasses::gap($block->gap),
        )]);
    }

    /**
     * The content as the view of the blocks of a page places it: each item
     * in a place of its own, a piece drawn already, a section, a row or a
     * stack with what it holds.
     *
     * @param  list<Piece>  $content
     * @return list<GridViewData|SectionViewData|ContainerViewData|TabsViewData|Htmlable>
     */
    private function placed(array $content, bool $skeleton): array
    {
        $placed = [];

        foreach ($content as $item) {
            $placed[] = $this->layout->organiser($item, function (array $inside) use ($skeleton): array {
                /** @var list<Piece> $inside checked already */
                return $this->placed($inside, $skeleton);
            }) ?? new HtmlString($this->piece($item, $skeleton));
        }

        return $placed;
    }

    /** One piece of a display: under its label when it has one, a grey bar in its place in a skeleton. */
    private function piece(Piece $piece, bool $skeleton): string
    {
        $label = $piece instanceof Labelled ? $piece->labelPart() : null;

        if (! $piece instanceof Labelled || $label === null) {
            return Places::draw($piece, Place::Display, waiting: $skeleton);
        }

        // A text in Markdown waits in a few lines, under its label too: one bar would not have its height.
        return $skeleton && $piece instanceof MarkdownPiece
            ? LabelledView::draw($label, $piece->drawWaiting(), '')
            : LabelledView::draw($label, $skeleton ? '' : $piece->labelledContent(), $piece->labelledClasses(), $skeleton);
    }
}
