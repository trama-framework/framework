<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery\Stories;

use Trama\Screen\Display\DisplayFactory;
use Trama\Screen\Gallery\GalleryCity;
use Trama\Screen\Gallery\Story;
use Trama\Screen\Gallery\StoryCase;

/**
 * @internal
 */
final class MarkdownStory extends Story
{
    public function __construct(private DisplayFactory $display) {}

    public function title(): string
    {
        return 'Markdown';
    }

    public function description(): string
    {
        return 'A text written in Markdown, such as the body of an issue, drawn as HTML on the server and styled by the panel, in the light theme and in the dark one: headings, lists, quotes, code, tables, lists of tasks and links. HTML written inside the text is shown as text, and a link to an address that runs code loses its address. A link to another site opens in a new tab. The field of Markdown previews a text with the same rule.';
    }

    public function cases(): array
    {
        return [
            StoryCase::display('A heading, a list, code, a table, a list of tasks and a link', fn () => [
                $this->display->markdown(<<<'MD'
                    ## The north workshop

                    Weaves **wool** and *linen* on three looms. See the [handbook](https://acme.test/handbook) or the page `/looms/north`.

                    - Jacquard, for patterns
                    - Wide warp, for blankets
                      - two shuttles
                    - Retired, kept for parts

                    > The second loom jams on long runs.

                    ```php
                    $loom->weave(metres: 40);
                    ```

                    | Loom | Metres a day |
                    |------|-------------:|
                    | Jacquard | 40 |
                    | Wide warp | 65 |

                    - [x] Order the new shuttle
                    - [ ] Fit the warp of the third loom
                    MD)->label('Notes'),
            ]),
            StoryCase::display('HTML written inside is shown as text, and a link that runs code loses its address', fn () => [
                $this->display->markdown("Before <script>alert('stolen')</script> after, <img src=\"x\" onerror=\"alert('stolen')\">, and [a link that runs code](javascript:alert(1)).")->label('Comment'),
            ]),
            StoryCase::display('A text that is missing keeps its label and a dash', fn () => [
                $this->display->markdown(null)->label('Notes'),
            ]),
            StoryCase::displaySkeleton('In a display that loads: grey lines under its label', fn (?GalleryCity $city) => [
                $this->display->markdown($city?->name)->label('Notes'),
            ]),
        ];
    }
}
