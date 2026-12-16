<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

/**
 * A button of a form that goes to the previous screen and sends nothing. It
 * is built with $action->cancel().
 */
final readonly class CancelAction
{
    /**
     * @internal A project builds an action with the action factory.
     */
    public function __construct() {}
}
