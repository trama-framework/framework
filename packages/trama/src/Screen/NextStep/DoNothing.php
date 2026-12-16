<?php

declare(strict_types=1);

namespace Trama\Screen\NextStep;

/**
 * The next step that stays where it is. It is built with
 * $nextStep->doNothing().
 */
final readonly class DoNothing
{
    /**
     * @internal A project builds a step with the factory of next steps.
     */
    public function __construct() {}
}
