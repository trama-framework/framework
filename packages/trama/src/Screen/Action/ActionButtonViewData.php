<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

use Illuminate\Contracts\Support\Htmlable;
use Trama\Screen\Table\ServerCall;

/**
 * One button of a row or of a block of actions, as it is drawn: an action,
 * which calls the server by its name, or a link, which only opens a page.
 *
 * @internal
 */
final readonly class ActionButtonViewData
{
    /**
     * @param  ?ServerCall  $call  what an action asks of the server, or null for a link
     * @param  ?string  $href  the address a link opens, or null for an action
     */
    public function __construct(
        public string $label,
        public ?Htmlable $icon,
        public ?ServerCall $call = null,
        public ?string $href = null,
    ) {}
}
