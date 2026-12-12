<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Block\BlockFactory;
use Trama\Screen\Color;
use Trama\Screen\Gallery\GalleryPictures;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\LabelStyle;
use Trama\Screen\Screen;
use Trama\Screen\Size;

/**
 * @internal
 */
final class PagePiecesStory extends Story
{
    public function __construct(private BlockFactory $block) {}

    public function title(): string
    {
        return 'Page pieces';
    }

    public function description(): string
    {
        return 'Simple pieces of a page, drawn with it where they are written, among the blocks, in grids and in sections: a paragraph of text, an icon alone, an image, and a list, numbered when its order matters or with bullets when it does not. They read nothing and keep nothing.';
    }

    public function cases(): array
    {
        return [
            StoryCase::layout('A text, a numbered list and a list with bullets, in a section', fn () => $this->block->section([
                $this->block->text('Acme sells through its looms. These steps get a new workshop ready in an afternoon.'),
                $this->block->list(['Add the workshop and its address', 'Name who runs it', 'Set the price of an hour of loom'])->ordered(),
                $this->block->text('What a workshop needs first:')->color(Color::Muted),
                $this->block->list(['A loom', 'Thread in two colours', 'A shuttle']),
            ])->title('Before the first sale')),
            StoryCase::layout('An icon alone, a text and an image, side by side', fn () => $this->block->grid([
                $this->block->icon(Icon::Sparkles)->color(Color::Primary)->label('New', fn (LabelStyle $label) => $label->hide()),
                $this->block->text('The north workshop opened this month, with three looms and a shuttle of its own.')->span(4, from: Screen::Medium),
                $this->block->image(GalleryPictures::LOGO, 'The logo of Acme')->size(Size::Medium)->span(2, from: Screen::Medium),
            ])->columns(7, from: Screen::Medium)),
        ];
    }
}
