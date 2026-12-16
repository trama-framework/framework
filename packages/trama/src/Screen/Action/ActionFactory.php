<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

use Closure;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\NextStep\NextStep;
use Trama\Screen\NextStep\NextStepFactory;

/**
 * Builds the buttons of a form: the ones that submit it, each pointing to a
 * method of the page, and the one that cancels. A form draws only the
 * buttons written with it.
 */
final readonly class ActionFactory
{
    /**
     * A button that submits the form: the fields marked required are
     * checked, and then the method runs, with the values of the form in
     * $context->formData and its record, when it has one, in $context->model.
     * It is written $action->submit('Save', $this->save(...)), and the method
     * always answers a next step. The first submit of a form is the one
     * Enter takes in a field of one line.
     *
     * @param  Closure(DataContext<Model>, NextStepFactory): NextStep  $method
     */
    public function submit(string $label, Closure $method): SubmitAction
    {
        return new SubmitAction($label, $method);
    }

    /**
     * A button that goes to the previous screen and sends nothing.
     */
    public function cancel(): CancelAction
    {
        return new CancelAction;
    }
}
