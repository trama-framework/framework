<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

/**
 * A notification of a story, as its view receives it: its text, for the
 * button that shows it again, and what the event of a notification carries.
 *
 * @internal
 */
final readonly class GalleryNotificationViewData
{
    /**
     * @param  array<string, mixed>  $payload  what the event carries to the page
     */
    public function __construct(
        public string $text,
        public array $payload,
    ) {}
}
