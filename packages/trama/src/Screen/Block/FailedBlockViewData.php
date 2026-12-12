<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Support\HtmlString;

/**
 * What the view of a block that failed receives: what it says, and the code
 * to quote to support when what happened is not for the person to read.
 *
 * @internal
 */
final readonly class FailedBlockViewData
{
    /**
     * @param  string  $message  the message the API wrote, or the generic one
     * @param  ?string  $help  the sentence with the code to quote to support, or null when the message of the API says what happened
     * @param  ?string  $code  the code in that sentence, drawn apart so it can be copied
     * @param  ?string  $referenceEvent  for a block of a shared reference, the event "Try again" sends, so every block of it loads again
     */
    public function __construct(
        public HtmlString $icon,
        public string $message,
        public ?string $help,
        public ?string $code,
        public string $tryAgain,
        public ?string $referenceEvent = null,
    ) {}
}
