<?php

declare(strict_types=1);

namespace Trama\Screen\Page;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Trama\Screen\Block\IconBlock;
use Trama\Screen\Block\ImageBlock;
use Trama\Screen\Block\ListBlock;
use Trama\Screen\Block\PieceBlock;
use Trama\Screen\Block\TextBlock;
use Trama\Screen\Icon\IconRenderer;
use Trama\Screen\Icon\IconSize;
use Trama\Screen\Picture;
use Trama\Screen\Tint;

/**
 * Draws a simple piece of a page, with the page: a text, an icon, an image or
 * a list. Everything written by the project is escaped.
 *
 * @internal
 */
final readonly class PieceRenderer
{
    public function __construct(private IconRenderer $icons) {}

    public function render(PieceBlock $piece): Htmlable
    {
        return new HtmlString(match (true) {
            $piece instanceof TextBlock => '<p class="trama-piece-text '.Tint::classOf($piece->color).'">'.e($piece->text).'</p>',
            $piece instanceof IconBlock => '<div class="trama-piece-icon '.Tint::classOf($piece->color).'">'.$this->icons->render($piece->icon, IconSize::Large)->toHtml().($piece->label === null ? '' : '<span class="fi-sr-only">'.e($piece->label).'</span>').'</div>',
            $piece instanceof ImageBlock => '<div class="trama-piece-image">'.Picture::of($piece->url, $piece->size, $piece->alternative)?->toHtml().'</div>',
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
