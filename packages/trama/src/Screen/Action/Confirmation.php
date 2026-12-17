<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

/**
 * What a person is asked before an action runs: a title, and a message under
 * it. It is built with the factory confirmation() of an action receives:
 * $confirmation->ask('Block this customer?', 'They will not be able to sign in.').
 */
final readonly class Confirmation
{
    /**
     * @internal A project builds a confirmation with the confirmation factory.
     *
     * @param  ?string  $message  the sentence under the title, or null for none
     */
    public function __construct(
        public string $title,
        public ?string $message = null,
    ) {}
}
