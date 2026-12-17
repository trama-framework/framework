<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

/**
 * Builds what a person is asked before an action runs. It arrives as an
 * argument of confirmation() of the action.
 */
final readonly class ConfirmationFactory
{
    /**
     * Asks before the action runs: the title is the question, the message
     * says what follows. The modal of the action shows them, above its
     * fields when it has some, with the button of the action and one to
     * cancel.
     */
    public function ask(string $title, ?string $message = null): Confirmation
    {
        return new Confirmation($title, $message);
    }
}
