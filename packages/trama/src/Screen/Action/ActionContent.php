<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

use LogicException;
use Trama\Data\Model;
use Trama\Data\Names;
use Trama\Instantiator;

/**
 * Reads what a place wrote of its actions, and refuses what makes no sense:
 * a list of actions and links, each action of a class that is an action, and
 * none twice. An action is known by its name, the name of its class without
 * its namespace, never by its place in the list: a list that changes between
 * the drawing and the click cannot run another action.
 *
 * @internal
 */
final readonly class ActionContent
{
    public function __construct(private Instantiator $instantiator) {}

    /**
     * @param  string  $where  the place, as a refusal says it: "rowActions() of [App\CustomerTable]"
     * @return list<UsedAction|LinkAction>
     */
    public function of(mixed $answered, string $where): array
    {
        $where = ucfirst($where);

        if (! is_array($answered)) {
            throw new LogicException("{$where} answered something that is not a list of actions. It returns [\$action->use(BlockCustomerAction::class), \$action->link('Orders', OrderListPage::class, customer: \$id)].");
        }

        $actions = [];
        $names = [];

        foreach ($answered as $action) {
            if (! $action instanceof UsedAction && ! $action instanceof LinkAction) {
                throw new LogicException("{$where} holds a [".get_debug_type($action).'], which is not an action of a row or of a block of actions. They are built with the action factory: $action->use(BlockCustomerAction::class) and $action->link(...). A submit and a cancel are buttons of a form.');
            }

            if ($action instanceof UsedAction) {
                $this->refuseWhatIsNotAnAction($action->actionClass, $where);
                $name = self::nameOf($action);

                if (in_array($name, $names, true)) {
                    throw new LogicException("{$where} uses the action [{$name}] twice. An action is run by its name, so a list has each action once.");
                }

                $names[] = $name;
            }

            $actions[] = $action;
        }

        return $actions;
    }

    /**
     * The buttons of a place with no record: links only. An action acts on a
     * record, so it is refused there.
     *
     * @param  string  $where  the place, as a refusal says it
     * @return list<LinkAction>
     */
    public function linksOnly(mixed $answered, string $where): array
    {
        $links = [];

        foreach ($this->of($answered, $where) as $action) {
            if ($action instanceof UsedAction) {
                throw new LogicException(ucfirst($where).' uses the action ['.$action->actionClass.'], and has no record for it to act on. Write ->record($customer) on the block, with a reference of the block factory: $customer = $block->record(SourceClass::class, $id).');
            }

            $links[] = $action;
        }

        return $links;
    }

    /** The name an action is run by: the name of its class, without its namespace. */
    public static function nameOf(UsedAction $action): string
    {
        return Names::shortClass($action->actionClass);
    }

    /**
     * The action of a class, built by the container: an action asks for
     * nothing in its constructor.
     *
     * @return ModelAction<Model>
     */
    public function instance(UsedAction $action): ModelAction
    {
        /** @var ModelAction<Model> */
        return $this->instantiator->make($action->actionClass);
    }

    private function refuseWhatIsNotAnAction(string $class, string $where): void
    {
        if (! is_subclass_of($class, ModelAction::class)) {
            throw new LogicException("{$where} uses [{$class}], which is not an action. An action class extends ModelAction: final class BlockCustomerAction extends ModelAction.");
        }
    }
}
