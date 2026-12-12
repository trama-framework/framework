<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Trama\Screen\Block\ListBlock;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\Color;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Piece\IconPiece;
use Trama\Screen\Piece\ImagePiece;
use Trama\Screen\Piece\Piece;
use Trama\Screen\Piece\SeparatorPiece;
use Trama\Screen\Piece\TextPiece;
use Trama\Screen\Size;
use Trama\Screen\Tint;

/**
 * Draws a piece of a page, with the page: a text, an icon, an image, any
 * other piece, or a list. Everything written by the project is escaped.
 *
 * @internal
 */
final readonly class PieceRenderer
{
    public function __construct(private IconRenderer $icons) {}

    public function render(Piece|PieceBlock $piece): Htmlable
    {
        return new HtmlString(match (true) {
            // A text is a paragraph of the page, an icon is large and grey unless a colour is said, an image large unless a size is said.
            $piece instanceof TextPiece => '<p class="trama-piece-text '.Tint::classOf($piece->color ?? Color::Default).'">'.$piece->withoutColor()->draw().'</p>',
            $piece instanceof IconPiece => '<div class="trama-piece-icon '.Tint::classOf($piece->color ?? Color::Muted).'">'.$this->icons->render($piece->icon, IconSize::Large)->toHtml().($piece->label === null ? '' : '<span class="fi-sr-only">'.e($piece->label).'</span>').'</div>',
            $piece instanceof ImagePiece => '<div class="trama-piece-image">'.$piece->drawAt(Size::Large).'</div>',
            $piece instanceof SeparatorPiece => $piece->draw(),
            $piece instanceof Piece => '<div class="trama-page-piece">'.$piece->draw().'</div>',
            $piece instanceof ListBlock => $this->listOf($piece),
            default => '',
        });
    }

    private function listOf(ListBlock $list): string
    {
        $tag = $list->ordered ? 'ol' : 'ul';
        $items = implode('', array_map(static fn (string $item): string => '<li>'.e($item).'</li>', $list->items));

        return "<{$tag} class=\"trama-piece-list trama-piece-list-".($list->ordered ? 'ordered' : 'bulleted')."\">{$items}</{$tag}>";
    }
}
