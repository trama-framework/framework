<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Trama\Screen\Block\ListBlock;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\ByScreen;
use Trama\Screen\Color;
use Trama\Screen\Part\IconPart;
use Trama\Screen\Part\IconStyle;
use Trama\Screen\Part\Labelled;
use Trama\Screen\Part\LabelledView;
use Trama\Screen\Piece\IconPiece;
use Trama\Screen\Piece\ImagePiece;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\SeparatorPiece;
use Trama\Screen\Piece\TextPiece;
use Trama\Screen\Service\StyleClasses;
use Trama\Screen\Size;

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
            // A text is a paragraph of the page, an icon is large and grey unless a colour is said, an image large unless a size is said.
            $piece instanceof TextPiece => '<p class="trama-piece-text '.StyleClasses::color(self::orElse($piece->color, Color::Default)).'">'.$piece->withoutColor()->drawn().'</p>',
            $piece instanceof IconPiece => '<div class="trama-piece-icon '.StyleClasses::color(self::orElse($piece->color, Color::Muted)).'">'.new IconPart($piece->icon, new IconStyle(size: $piece->size))->html(Size::Large).'</div>',
            $piece instanceof ImagePiece => '<div class="trama-piece-image">'.$piece->drawAt(Size::Large).'</div>',
            $piece instanceof SeparatorPiece => $piece->draw(),
            $piece instanceof Labelled => '<div class="trama-page-piece">'.$piece->drawn().'</div>',
            $piece instanceof Piece => '<div class="trama-page-piece">'.$piece->draw().'</div>',
            $piece instanceof ListBlock => $this->listOf($piece),
            default => '',
        };
    }

    /**
     * A colour by screen, with the one of the page on every screen where none is said.
     *
     * @param  ByScreen<?Color>  $color
     * @return ByScreen<?Color>
     */
    private static function orElse(ByScreen $color, Color $default): ByScreen
    {
        return $color->base === null ? $color->at($default, null) : $color;
    }

    private function listOf(ListBlock $list): string
    {
        $tag = $list->ordered ? 'ol' : 'ul';
        $items = implode('', array_map(static fn (string $item): string => '<li>'.e($item).'</li>', $list->items));

        return "<{$tag} class=\"trama-piece-list trama-piece-list-".($list->ordered ? 'ordered' : 'bulleted')."\">{$items}</{$tag}>";
    }
}
