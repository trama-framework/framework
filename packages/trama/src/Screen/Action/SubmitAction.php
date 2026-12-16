<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

use Closure;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\NextStep\NextStepFactory;

/**
 * A button that submits a form through a method of the page. It is built
 * with $action->submit().
 */
final readonly class SubmitAction
{
    /**
     * @internal A project builds an action with the action factory.
     *
     * @param  Closure(DataContext<Model>, NextStepFactory): mixed  $method  what it answers is checked when it runs: a next step
     */
    public function __construct(
        public string $label,
        public Closure $method,
    ) {}
}
