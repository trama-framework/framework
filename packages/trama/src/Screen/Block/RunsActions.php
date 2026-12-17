<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Locked;
use Trama\Answered;
use Trama\Data\FormData;
use Trama\Data\Model;
use Trama\Data\Session;
use Trama\Screen\Action\ActionButtons;
use Trama\Screen\Action\ActionContent;
use Trama\Screen\Action\ActionRenderer;
use Trama\Screen\Action\ConfirmationFactory;
use Trama\Screen\Action\LinkAction;
use Trama\Screen\Action\ModelAction;
use Trama\Screen\Action\UsedAction;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldFactory;
use Trama\Screen\Form\FormContent;
use Trama\Screen\NextStep\NextStep;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\Notification\Notification;
use Trama\Texts;

/**
 * A block whose records have actions: the rows of a table, the record of a
 * block of actions. The one place where an action is drawn, asked, judged
 * and run.
 *
 * An action is asked by the id of its record and its name, never by its
 * place. Both come from the browser, and are only names: the record is read
 * again from its source, the actions of the place are asked again for it,
 * and the action is run only when it is among them and visible() says so
 * now. An action with fields or a confirmation is asked first: the block
 * keeps which record and which action, where the browser cannot change
 * them, and draws its modal; the action runs when the person confirms, and
 * is judged again then. Of the modal the browser sends only what was typed,
 * and only the value of each field is kept, checked for its type.
 *
 * @internal
 */
trait RunsActions
{
    use TakesNextSteps;

    /**
     * The action being asked, in its modal: the id of its record and its
     * name. Null when none is.
     *
     * @var ?array{id: string, name: string}
     */
    #[Locked]
    public ?array $acting = null;

    /**
     * What the person typed in the fields of the modal, nested as their names
     * with a dot say. The browser may send anything here: only the value of
     * each field is kept, checked for its type.
     *
     * @var array<array-key, mixed>
     */
    public array $actionData = [];

    /** The record of the action being asked, once read in this request. */
    private ?Model $actingRecord = null;

    /**
     * The actions of the place for one record, as the project wrote them,
     * checked.
     *
     * @return list<UsedAction|LinkAction>
     */
    abstract protected function actionsFor(Model $record): array;

    /**
     * The record an action is asked for, read again from its source, or null
     * when the id is not one of a record of this place.
     */
    abstract protected function recordToActOn(string $id, ?Session $session): ?Model;

    /** The record the records of the place are of, for a row of a table of a record; null otherwise. */
    abstract protected function parentOfTheRecords(): ?Model;

    /** The place, as a refusal says it: "a row of the table [App\CustomerTable]". */
    abstract protected function actionPlace(): string;

    /** Whether the block draws again by itself after an action, or has to be asked to: the table draws again with the answer, a block of a record is asked again. */
    abstract protected function reloadsItselfAfterAnAction(): bool;

    /**
     * The person pressed an action. One with fields or a confirmation opens
     * its modal; one with neither runs now.
     *
     * @internal Called by Livewire.
     */
    public function startAction(mixed $id, mixed $name): void
    {
        $this->closeAction();

        if (! is_string($id) || ! is_string($name)) {
            return;
        }

        $judged = $this->judged($id, $name);

        if ($judged === null) {
            return;
        }

        [$record, $used, $action] = $judged;
        $context = $this->contextOf($record, $this->parentOfTheRecords());
        $fields = $this->fieldsOf($action, $record);

        if ($fields !== [] || $action->confirmation(new ConfirmationFactory, $context) !== null) {
            $this->acting = ['id' => $id, 'name' => $name];
            $this->actionData = $this->make(FormContent::class)->empty($fields);

            return;
        }

        $this->runAction($record, $used, $action, [], []);
    }

    /**
     * The person confirmed the modal: the fields marked required are
     * checked, and the action, judged again, runs.
     *
     * @internal Called by Livewire.
     */
    public function confirmAction(): void
    {
        if ($this->acting === null) {
            return;
        }

        $judged = $this->judged($this->acting['id'], $this->acting['name']);

        if ($judged === null) {
            $this->closeAction();

            return;
        }

        [$record, $used, $action] = $judged;
        $fields = $this->fieldsOf($action, $record);
        $content = $this->make(FormContent::class);

        $this->resetErrorBag();
        $this->actionData = $values = $content->checked($fields, $this->actionData);

        // The presentation validation: the API still validates.
        $missing = $content->missing($fields, $values);

        if ($missing !== []) {
            foreach ($missing as $name) {
                $this->addError($this->actionErrorKey($name), Texts::of('trama::form.required'));
            }

            return;
        }

        $this->runAction($record, $used, $action, $fields, $values);
    }

    /**
     * The person closed the modal, with its button or with Escape: nothing
     * runs, and what was typed is gone.
     *
     * @internal Called by Livewire.
     */
    public function closeAction(): void
    {
        $this->acting = null;
        $this->actionData = [];
        $this->actingRecord = null;
        $this->resetErrorBag();
    }

    /**
     * The buttons of the actions of one record, each that is visible for it,
     * in the order written.
     */
    final protected function actionButtons(Model $record): ?Htmlable
    {
        $actions = $this->actionsFor($record);

        return $actions === [] ? null : $this->make(ActionButtons::class)->of($actions, $this->contextOf($record, $this->parentOfTheRecords()), $record->id, $this->panelOfTheBlock(), $this->actionPlace());
    }

    /** The modal of the action being asked, or null when none is. */
    final protected function actionModal(): ?Htmlable
    {
        if ($this->acting === null) {
            return null;
        }

        $judged = $this->judged($this->acting['id'], $this->acting['name']);

        if ($judged === null) {
            $this->closeAction();

            return null;
        }

        [$record, , $action] = $judged;
        $context = $this->contextOf($record, $this->parentOfTheRecords());
        $fields = $this->fieldsOf($action, $record);
        $confirmation = $action->confirmation(new ConfirmationFactory, $context);
        $label = $action->label($context);

        return $this->make(ActionRenderer::class)->modal(
            heading: $confirmation->title ?? $label,
            message: $confirmation?->message,
            fields: $fields,
            values: $this->make(FormContent::class)->checked($fields, $this->actionData),
            errors: $this->errorsOf($fields, $this->actionErrorKey(...)),
            confirm: $label,
            id: ($this->layer === '' ? '' : "{$this->layer}-")."action{$this->position}",
        );
    }

    /**
     * The record, the use and the action asked, when the action is one of
     * the place for that record and is visible for it now. Otherwise null:
     * nothing runs, and the person is told it is not there any more.
     *
     * @return ?array{Model, UsedAction, ModelAction<Model>}
     */
    private function judged(string $id, string $name): ?array
    {
        try {
            $record = $this->actingRecord !== null && $this->actingRecord->id === $id
                ? $this->actingRecord
                : $this->ask(fn (?Session $session) => $this->recordToActOn($id, $session));
        } catch (BlockStopped) {
            return null;
        }

        $used = $record === null ? null : array_find($this->actionsFor($record), static fn (UsedAction|LinkAction $action): bool => $action instanceof UsedAction && ActionContent::nameOf($action) === $name);

        if ($record === null || ! $used instanceof UsedAction) {
            $this->notify(Notification::wentWrong(Texts::of('trama::action.unavailable')));

            return null;
        }

        $action = $this->make(ActionContent::class)->instance($used);

        // Judged again, with what is true now: an action that is not visible cannot be called by its name.
        if (! $action->visible($this->contextOf($record, $this->parentOfTheRecords()))) {
            $this->notify(Notification::wentWrong(Texts::of('trama::action.unavailable')));

            return null;
        }

        $this->actingRecord = $record;

        return [$record, $used, $action];
    }

    /**
     * Runs an action, once. Its step is the one of the place, when the place
     * wrote one, with the notification of the action when that step says
     * none. On a failure the modal stays, with what was typed.
     *
     * @param  ModelAction<Model>  $action
     * @param  list<Field<object>>  $fields
     * @param  array<string, mixed>  $values  checked already
     */
    private function runAction(Model $record, UsedAction $used, ModelAction $action, array $fields, array $values): void
    {
        $where = 'The action ['.$used->actionClass.'] of '.$this->actionPlace();
        $context = $this->contextThatActs($record, new FormData($values), $this->parentOfTheRecords());
        $factory = new NextStepFactory;

        $step = $this->answerOf(static function () use ($action, $used, $context, $factory, $where): NextStep {
            $own = $action->submit($context, $factory);

            if ($used->nextStep === null) {
                return $own;
            }

            $place = ($used->nextStep)($context, $factory);

            if (! $place instanceof NextStep) {
                throw Answered::refusal("{$where} has a method in nextStep() that", 'a next step', $place, 'It answers $nextStep->doNothing(), or another step of the factory of next steps.');
            }

            // The notification of the place, and when it says none, the one of the action.
            return $place->notification === null && $own->notification !== null ? $place->notify($own->notification) : $place;
        }, $fields, $this->actionErrorKey(...), $where);

        if ($step === null) {
            return;
        }

        $this->closeAction();
        $this->take($step, $where, ! $this->reloadsItselfAfterAnAction());
    }

    /**
     * The fields of an action for a record, checked.
     *
     * @param  ModelAction<Model>  $action
     * @return list<Field<object>>
     */
    private function fieldsOf(ModelAction $action, Model $record): array
    {
        return $action->fields(new FieldFactory, $this->contextOf($record, $this->parentOfTheRecords()));
    }

    /** What the messages of a field of the modal are kept under. A dot of its name would be read as a path. */
    private function actionErrorKey(string $name): string
    {
        return 'action:'.str_replace('.', '/', $name);
    }
}
