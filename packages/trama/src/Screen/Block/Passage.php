<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Trama\Data\Session;

/**
 * What the middleware of a page answered for one block: it let the block
 * through, with a session or with none, it sent the person elsewhere, or it
 * refused.
 *
 * @internal
 */
final readonly class Passage
{
    /**
     * @param  ?Session  $session  who is signed in to the panel, found before the middleware ran, or nobody
     * @param  ?string  $redirect  where a middleware sent the person, or null
     * @param  bool  $refused  whether a middleware answered with anything else that is not a pass: the person has no access to this block
     */
    public function __construct(
        public ?Session $session,
        public ?string $redirect,
        public bool $refused = false,
    ) {}
}
