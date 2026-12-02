<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

/**
 * What the view of a story receives.
 *
 * @internal
 */
final readonly class StoryViewData
{
    /**
     * @param  list<StoryCaseViewData>  $cases
     * @param  bool  $wide  whether each case takes the whole width, as a table does
     * @param  ?string  $serverState  what the server has for the story, as text, or null when it keeps nothing
     */
    public function __construct(
        public string $title,
        public string $description,
        public array $cases,
        public bool $wide,
        public ?string $serverState,
    ) {}
}
