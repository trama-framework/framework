<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

use Trama\Data\DataContext;
use Trama\Data\Model;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Icon\IconSet;
use Trama\Screen\NextStep\NextStep;
use Trama\Screen\NextStep\NextStepFactory;

/**
 * An operation on one record, with a name and a class of its own, extended
 * by a project: BlockCustomerAction, DeleteOrderAction. It is used in the
 * rows of a table and in a block of actions of a page, with
 * $action->use(BlockCustomerAction::class), and acts on the record of that
 * place, $context->model.
 *
 * Every method receives the context: the same action is asked once for each
 * row a table draws, and holds nothing of a row. There are no hooks: a
 * method is overridden, and the rest keeps its default.
 *
 * An action with fields or a confirmation opens in a modal, and runs when
 * the person confirms; one with neither runs at the click. Whether it is
 * there is asked again when it runs: one that is not visible then is not
 * run. submit() writes through a source, $context->source(CustomerSource::class),
 * and answers what the screen does next. A validation the API refuses marks
 * the fields of the modal, and anything else it refuses is a notification,
 * as for a form.
 *
 * @template T of Model
 */
abstract class ModelAction
{
    /**
     * The text of its button, and the heading of its modal.
     *
     * @param  DataContext<T>  $context
     */
    abstract public function label(DataContext $context): string;

    /**
     * Runs the operation, with the record in $context->model and, when the
     * action has fields, their values in $context->formData. It writes with
     * the source it names, $context->source(CustomerSource::class), and
     * answers a next step, always: $nextStep->doNothing()->notify('Customer blocked.').
     * The place that uses the action may answer another step with ->nextStep().
     *
     * @param  DataContext<T>  $context
     */
    abstract public function submit(DataContext $context, NextStepFactory $nextStep): NextStep;

    /**
     * The icon of its button, or null for none, which is the default.
     *
     * @param  DataContext<T>  $context
     */
    public function icon(DataContext $context): ?IconSet
    {
        return null;
    }

    /**
     * Whether the action is there for this record. It is asked for each row
     * a table draws, and again when the action runs: an action that is not
     * visible then is not run. A permission the API gives is read here, from
     * the record: $context->model->meta->can('block'). The default is true.
     *
     * @param  DataContext<T>  $context
     */
    public function visible(DataContext $context): bool
    {
        return true;
    }

    /**
     * What the person is asked before the action runs, built with the
     * factory: $confirmation->ask('Block this customer?', 'They will not be able to sign in.').
     * Null, the default, asks nothing.
     *
     * @param  DataContext<T>  $context
     */
    public function confirmation(ConfirmationFactory $confirmation, DataContext $context): ?Confirmation
    {
        return null;
    }

    /**
     * The fields the person fills before the action runs, shown in its
     * modal, each starting empty. Their values arrive in submit() as
     * $context->formData. A field marked required is checked before submit()
     * runs. The default is none.
     *
     * @param  DataContext<T>  $context
     * @return list<Field<object>>
     */
    public function fields(FieldFactory $field, DataContext $context): array
    {
        return [];
    }
}
