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
use Trama\Screen\Part\Labelled;
use Trama\Screen\Part\LabelledView;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\SeparatorPiece;
use Trama\Screen\Piece\TextPiece;
use Trama\Screen\Service\StyleClasses;

/**
 * Draws the pieces of a display, laid out in its grids, rows, stacks and
 * sections with the views a page draws them with: builds what its view
 * receives and hands it over as $data. A piece with a label is drawn with
 * it, as in every place.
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
            content: $this->placed($content, false, $loading !== null),
            framed: ! DisplayContent::holdsASection($content),
            loading: $loading,
            verticalAlignment: $block === null ? '' : StyleClasses::verticalAlignment($block->verticalAlignment),
            gap: $block === null ? '' : StyleClasses::gap($block->gap),
        )]);
    }

    /**
     * The content as the view of the blocks of a page places it. Pieces with
     * a label written one after the other are drawn together, side by side
     * as many as fit; in a grid, a row or a stack, each is in its own place.
     *
     * @param  list<Piece>  $content
     * @return list<GridViewData|SectionViewData|ContainerViewData|Htmlable>
     */
    private function placed(array $content, bool $oneAPlace, bool $skeleton): array
    {
        $placed = [];
        $labelled = [];

        foreach ($content as $item) {
            $label = $item instanceof Labelled ? $item->labelPart() : null;

            if ($item instanceof Labelled && $label !== null) {
                $labelled[] = LabelledView::value($label, $skeleton ? '' : $item->labelledContent(), $item->labelledClasses());

                if ($oneAPlace) {
                    $placed[] = new HtmlString(LabelledView::draw($labelled, $skeleton));
                    $labelled = [];
                }

                continue;
            }

            if ($labelled !== []) {
                $placed[] = new HtmlString(LabelledView::draw($labelled, $skeleton));
                $labelled = [];
            }

            // Each item of a grid, a row or a stack in its own place; a section, with its pieces together.
            $placed[] = $this->layout->organiser($item, function (array $inside, bool $oneAPlace) use ($skeleton): array {
                /** @var list<Piece> $inside checked already */
                return $this->placed($inside, $oneAPlace, $skeleton);
            }) ?? match (true) {
                // A piece stands among the others, the width of its place; a separator is a line across.
                $item instanceof SeparatorPiece => new HtmlString($item->draw()),
                // While the display loads, a text has a grey bar of its size.
                $skeleton && $item instanceof TextPiece => new HtmlString('<div class="trama-display-piece">'.$item->drawWaiting().'</div>'),
                default => new HtmlString('<div class="trama-display-piece">'.$item->draw().'</div>'),
            };
        }

        if ($labelled !== []) {
            $placed[] = new HtmlString(LabelledView::draw($labelled, $skeleton));
        }

        return $placed;
    }
}
