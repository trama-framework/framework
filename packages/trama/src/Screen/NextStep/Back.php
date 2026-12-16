<?php

declare(strict_types=1);

namespace Trama\Screen\NextStep;

/**
 * The next step that goes to the previous screen, as the back button of the
 * browser does. It is built with $nextStep->back().
 */
final readonly class Back extends NextStep
{
    /**
     * @internal A project builds a step with the factory of next steps.
     */
    public function __construct()
    {
        parent::__construct();
    }
}
