<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Action\CancelAction;
use Trama\Screen\Action\SubmitAction;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldFactory;
use UnitEnum;

/**
 * A block that is a form: one set of values, sent together, with the
 * buttons written for it. Each field is bound by its name to the property of
 * the record with that name, a dot reaching a nested object.
 *
 * Its first values come from a record, said with record(): then it loads
 * when it is seen, as every block, and shows its fields disabled meanwhile.
 * With no record it starts empty, a form that creates, and is ready with its
 * page. It draws no button of its own: actions() writes them, and at least
 * one submits. It draws no frame: a section is the box.
 */
final readonly class FormBlock extends Block
{
    use ComesWithPage;
    use Named;

    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  Closure(FieldFactory): mixed  $fields  what it answers is checked when it is read: its fields
     * @param  ?RecordReference  $reference  the record its first values come from, or null for a form that starts empty
     * @param  ?Closure(ActionFactory): mixed  $actions  its buttons, checked when they are read, or null until actions() is written
     * @param  bool  $comesWithPage  whether it is ready with its page, and not loaded when it is seen
     * @param  ?UnitEnum  $name  its name on its page, or null for none
     */
    public function __construct(
        public Closure $fields,
        public ?RecordReference $reference = null,
        public ?Closure $actions = null,
        public bool $comesWithPage = false,
        public ?UnitEnum $name = null,
    ) {}

    /**
     * The record the form starts from, a reference of the block factory:
     * $block->record(SourceClass::class, $id). Each field shows the property
     * of the record with its name. It is read once for every block that uses
     * the same reference, and they load together. In the method of a submit
     * it is $context->model. Without it the form starts empty.
     */
    public function record(RecordReference $reference): self
    {
        return clone ($this, ['reference' => $reference]);
    }

    /**
     * The buttons of the form, in the order they are drawn: the function
     * receives the action factory and answers $action->submit('Save', $this->save(...))
     * and $action->cancel(). A form with no submit is refused.
     *
     * @param  Closure(ActionFactory): list<SubmitAction|CancelAction>  $actions
     */
    public function actions(Closure $actions): self
    {
        return clone ($this, ['actions' => $actions]);
    }

    /**
     * Whether it loads in a request of its own: a form with a record, unless
     * it comes with its page. A form with no record has nothing to wait for.
     *
     * @internal
     */
    public function loadsApart(): bool
    {
        return $this->reference !== null && ! $this->comesWithPage;
    }
}
