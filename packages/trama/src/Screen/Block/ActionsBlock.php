<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Closure;
use Trama\Screen\Action\ActionFactory;
use Trama\Screen\Action\LinkAction;
use Trama\Screen\Action\UsedAction;
use UnitEnum;

/**
 * A block of buttons on a page, each an action on one record or a link:
 * $block->actions(fn (ActionFactory $action): array => [$action->use(BlockCustomerAction::class)])->record($customer).
 *
 * Its record is said with record(), as a display says it, and it loads with
 * the other blocks of that reference. An action is there when its visible()
 * says so; after an action that stays, the block draws again, and an action
 * that stopped being visible leaves. With no record it holds links only.
 */
final readonly class ActionsBlock extends Block
{
    use ComesWithPage;
    use Named;

    /**
     * @internal A project builds a block with the block factory.
     *
     * @param  Closure(ActionFactory): mixed  $actions  what it answers is checked when it is read: its buttons
     * @param  ?RecordReference  $reference  the record its actions act on, or null for a block of links
     * @param  bool  $comesWithPage  whether it is ready with its page, and not loaded when it is seen
     * @param  ?UnitEnum  $name  its name on its page, or null for none
     */
    public function __construct(
        public Closure $actions,
        public ?RecordReference $reference = null,
        public bool $comesWithPage = false,
        public ?UnitEnum $name = null,
    ) {}

    /**
     * The record its actions act on, a reference of the block factory:
     * $block->record(CustomerSource::class, $id). In each action it is
     * $context->model. It is read once for every block that uses the same
     * reference, and they load together.
     */
    public function record(RecordReference $reference): self
    {
        return clone ($this, ['reference' => $reference]);
    }

    /**
     * Whether it loads in a request of its own: a block with a record, unless
     * it comes with its page. A block of links has nothing to wait for.
     *
     * @internal
     */
    public function loadsApart(): bool
    {
        return $this->reference !== null && ! $this->comesWithPage;
    }

    /**
     * The buttons, as its function answers them, before they are checked.
     *
     * @internal
     *
     * @return list<UsedAction|LinkAction>|mixed
     */
    public function answered(): mixed
    {
        return ($this->actions)(new ActionFactory);
    }
}
