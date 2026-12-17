<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;

/**
 * @internal
 */
final class MarkdownFieldStory extends Story
{
    public function __construct(private FieldFactory $field) {}

    public function title(): string
    {
        return 'Markdown field';
    }

    public function description(): string
    {
        return 'A text written in Markdown, such as a comment, in two tabs: Write, a text area, and Preview, the text as the panel will show it, drawn by the server with the rule of the piece of Markdown, each time the tab is opened with another text. What is sent is the text as written. After an answer that marked it, it opens on Write, with its message. It has no bar of formatting and no upload of files.';
    }

    public function cases(): array
    {
        return [
            StoryCase::field('Write: the text area, with a placeholder', fn () => $this->field->markdown('comment')->placeholder('Leave a comment')),
            StoryCase::field('Preview: the text as the panel will show it', fn () => $this->field->markdown('body')->rows(5)->openOnPreview()),
            StoryCase::field('Required, with an error: on Write, with its message', fn () => $this->field->markdown('reason')->required()),
        ];
    }

    public function values(): array
    {
        return [
            'comment' => '',
            'body' => "## Steps\n\nThe shuttle of the **second loom** jams on long runs.\n\n- [x] Order a new shuttle\n- [ ] Fit it\n\nSee `loom-2` and the [handbook](https://acme.test/handbook).",
            'reason' => '',
        ];
    }

    public function errors(): array
    {
        return ['reason' => 'Say why the order was cancelled.'];
    }
}
