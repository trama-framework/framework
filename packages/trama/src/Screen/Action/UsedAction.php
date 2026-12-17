<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

use Closure;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\NextStep\NextStep;
use Trama\Screen\NextStep\NextStepFactory;

/**
 * An action class used in one place: a row of a table, a block of actions.
 * It is built with $action->use(BlockCustomerAction::class), and the place
 * may answer its own next step with ->nextStep().
 */
final readonly class UsedAction
{
    /**
     * @internal A project builds it with the action factory.
     *
     * @param  class-string<ModelAction<covariant Model>>  $actionClass
     * @param  ?Closure(DataContext<Model>, NextStepFactory): mixed  $nextStep  the step of the place, or null for the one of the action; what it answers is checked when it runs: a next step
     */
    public function __construct(
        public string $actionClass,
        public ?Closure $nextStep = null,
    ) {}

    /**
     * The next step of this place, in the place of the one the action
     * answers: a method of the page or of the table,
     * ->nextStep($this->afterBlock(...)), called after submit() of the action
     * with the same context. Where the screen goes, and what reloads, is what
     * this step says. Its notification is shown; when it says none, the one
     * of the action is.
     *
     * @param  Closure(DataContext<Model>, NextStepFactory): NextStep  $method
     */
    public function nextStep(Closure $method): self
    {
        return new self($this->actionClass, $method);
    }
}
