<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

use Illuminate\Contracts\Support\Htmlable;

/**
 * What the view of the modal of an action receives: what it asks, its
 * fields drawn, and its two buttons.
 *
 * @internal
 */
final readonly class ActionModalViewData
{
    /**
     * @param  string  $id  what names the modal on the page: its heading and its message are named after it
     * @param  ?string  $message  the sentence under the heading, or null for none
     * @param  list<Htmlable>  $fields  the fields, drawn, in order
     * @param  string  $confirm  the text of the button that runs the action: its label
     */
    public function __construct(
        public string $id,
        public string $heading,
        public ?string $message,
        public array $fields,
        public string $confirm,
        public string $cancel,
    ) {}
}
