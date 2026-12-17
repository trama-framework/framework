<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

use Closure;
use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\NextStep\NextStep;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\Page\Page;

/**
 * Builds the buttons of a place: the actions of a row of a table and of a
 * block of actions, and the buttons of a form. It arrives as an argument of
 * the function or the method that answers them, and a place draws only the
 * buttons written there.
 */
final readonly class ActionFactory
{
    /**
     * An action class: $action->use(BlockCustomerAction::class). It acts on
     * the record of the place, a row or the record of the block, and is
     * there when visible() of the action says so. The place may answer its
     * own next step with ->nextStep($this->afterBlock(...)).
     *
     * @param  class-string<ModelAction<covariant Model>>  $actionClass
     */
    public function use(string $actionClass): UsedAction
    {
        return new UsedAction($actionClass);
    }

    /**
     * A button that opens a page of the panel, and sends nothing. The values
     * of its address are written each by its name, as for openInPage():
     * $action->link('Orders', OrderListPage::class, customer: $id). They are
     * checked against the route of the page when the button is drawn.
     *
     * @param  class-string<Page>  $page
     */
    public function link(string $label, string $page, string ...$values): LinkAction
    {
        return new LinkAction($label, $page, $values);
    }

    /**
     * A button that submits the form: the fields marked required are
     * checked, and then the method runs, with the values of the form in
     * $context->formData and its record, when it has one, in $context->model.
     * It is written $action->submit('Save', $this->save(...)), and the method
     * always answers a next step. The first submit of a form is the one
     * Enter takes in a field of one line. It is a button of a form only.
     *
     * @param  Closure(DataContext<Model>, NextStepFactory): NextStep  $method
     */
    public function submit(string $label, Closure $method): SubmitAction
    {
        return new SubmitAction($label, $method);
    }

    /**
     * A button of a form that goes to the previous screen and sends nothing:
     * in a page opened over another, it closes that page. It is a button of
     * a form only.
     */
    public function cancel(): CancelAction
    {
        return new CancelAction;
    }
}
