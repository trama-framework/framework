<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;

/**
 * @internal
 */
final class TextAreaStory extends Story
{
    public function __construct(private FieldFactory $field) {}

    public function title(): string
    {
        return 'Text area';
    }

    public function description(): string
    {
        return 'Many lines of text, such as a comment. It shows three lines unless it says another number; the person may pull it taller, and a longer text scrolls inside it.';
    }

    public function cases(): array
    {
        return [
            StoryCase::field('Empty, with a placeholder', fn () => $this->field->textarea('comment')->placeholder('Write what happened')),
            StoryCase::field('With a text longer than its lines, and five lines', fn () => $this->field->textarea('description')->rows(5)),
            StoryCase::field('Required, with an error', fn () => $this->field->textarea('reason')->required()),
            StoryCase::field('Disabled', fn () => $this->field->textarea('notes')->disabled()),
        ];
    }

    public function values(): array
    {
        return [
            'comment' => '',
            'description' => "The north workshop opened in December with three looms.\n\nThe shuttle of the second loom jams on long runs: the thread catches on the edge of the frame. A new shuttle is on its way from the south workshop, and until then the loom runs short pieces only.\n\nThe third loom waits for its warp.",
            'reason' => '',
            'notes' => 'Imported from the old system.',
        ];
    }

    public function errors(): array
    {
        return ['reason' => 'Say why the order was cancelled.'];
    }
}
