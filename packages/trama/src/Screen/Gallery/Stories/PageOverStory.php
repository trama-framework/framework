<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Gallery\GalleryCityPage;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInModal;
use Trama\Screen\NextStep\OpenInSlideOver;

/**
 * @internal
 */
final class PageOverStory extends Story
{
    public function title(): string
    {
        return 'Page over another';
    }

    public function description(): string
    {
        return 'A page opened over the one that is there, by a click on a row or by an action: the same page class, with its title and its blocks, each loading apart as on a page. In a modal, or in a panel that slides in from the side. Its head has a link to the page itself; Escape and its button close it, and the focus goes back to what opened it. The address of the browser stays the one of the page under it.';
    }

    public function cases(): array
    {
        return [
            StoryCase::pageOver('In a modal', fn (NextStepFactory $nextStep): OpenInModal => $nextStep->openInModal(GalleryCityPage::class, city: 'lisbon')),
            StoryCase::pageOver('In a slide-over', fn (NextStepFactory $nextStep): OpenInSlideOver => $nextStep->openInSlideOver(GalleryCityPage::class, city: 'lisbon')),
        ];
    }
}
