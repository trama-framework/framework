<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;
use Trama\Screen\Icon\Icon;
use Trama\Screen\Part\TitleStyle;
use Trama\Screen\Table\EmptyStateFactory;

/**
 * @internal
 */
final class EmptyStateStory extends Story
{
    public function __construct(private EmptyStateFactory $emptyState) {}

    public function title(): string
    {
        return 'Empty state';
    }

    public function description(): string
    {
        return 'What a display shows in its place when its record is not there, when its page wrote it with emptyState(): the same piece a table shows when it has no records, with a title, and a description and an icon when the page wants them. Without it, a record not found fails the block, with "Try again".';
    }

    public function cases(): array
    {
        return [
            StoryCase::emptyBlock('A title, a description and an icon', fn () => $this->emptyState->title('No plan yet', fn (TitleStyle $title) => $title->icon(Icon::CreditCard)->description('The plan of this account shows up here once it chooses one.'))),
            StoryCase::emptyBlock('A title alone', fn () => $this->emptyState->title('Nothing to show')),
        ];
    }
}
