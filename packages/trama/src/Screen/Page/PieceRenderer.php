<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Trama\Screen\Block\ListBlock;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Part\LabelledView;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\Place;
use Trama\Screen\Piece\Places;

/**
 * Draws a piece of a page, with the page: a text, an icon, an image, any
 * other piece, or a list. Everything written by the project is escaped.
 *
 * @internal
 */
final readonly class PieceRenderer
{
    public function render(Piece|PieceBlock $piece): Htmlable
    {
        $label = $piece instanceof Labelled ? $piece->labelPart() : null;
        $drawn = $this->drawn($piece);

        // With its label, the piece is drawn as on a page, under the label every place draws.
        return new HtmlString($label === null ? $drawn : LabelledView::draw([LabelledView::value($label, $drawn, '')]));
    }

    private function drawn(Piece|PieceBlock $piece): string
    {
        return match (true) {
            $piece instanceof Piece => Places::draw($piece, Place::Page),
            $piece instanceof ListBlock => $this->listOf($piece),
            default => '',
        };
    }

    private function listOf(ListBlock $list): string
    {
        $tag = $list->ordered ? 'ol' : 'ul';
        $items = implode('', array_map(static fn (string $item): string => '<li>'.e($item).'</li>', $list->items));

        return "<{$tag} class=\"trama-piece-list trama-piece-list-".($list->ordered ? 'ordered' : 'bulleted')."\">{$items}</{$tag}>";
    }
}
