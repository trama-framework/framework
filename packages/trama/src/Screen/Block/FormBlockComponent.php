<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\View;
use Illuminate\Support\MessageBag;
use Livewire\Attributes\Locked;
use LogicException;
use Throwable;
use Trama\Answered;
use Trama\Data\Api\ConflictException;
use Trama\Data\Api\ForbiddenException;
use Trama\Data\Api\NotFoundException;
use Trama\Data\Api\ValidationException;
use Trama\Data\FormData;
use Trama\Screen\Action\CancelAction;
use Trama\Screen\Action\SubmitAction;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FormContent;
use Trama\Screen\Form\FormRenderer;
use Trama\Screen\NextStep\Back;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStep;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\NextStep\OpenInPage;
use Trama\Screen\NextStep\PageAddresses;
use Trama\Screen\Notification\Notification;
use Trama\Screen\Page\Page;
use Trama\Screen\Page\PageLayout;
use Trama\Screen\Panel\Panel;
use Trama\Texts;

/**
 * The block that is a form: it holds the values the person types, and sends
 * them through the method of the page a submit points to.
 *
 * Its state is where it is, as every block, and the values of its fields:
 * what the person typed, which is theirs. Nothing of its record is kept: the
 * values a form with a record starts with are read from it once, when the
 * form loads and each time it is asked again, and the record itself is read
 * again for the method of a submit. The fields and the buttons are functions
 * of the page, asked of the page in every request.
 *
 * What the browser sends is never used as it comes: of the values, only the
 * one of each field of the form is kept, checked for its type, and a submit
 * is asked by its place among the actions of the form.
 *
 * A submit runs the presentation validation, then the method, once. What the
 * method answers is a next step, and the block takes it: it stays, and says
 * which blocks reload, or it leaves. When the method throws, the screen
 * stays and keeps what was typed: a validation marks each field with the
 * message the API wrote, a refusal is a notification with the message of the
 * API, and anything else a notification with the code of the request. A
 * defect of the project, a LogicException, goes up.
 *
 * @internal
 */
final class FormBlockComponent extends BlockComponent
{
    public const string NAME = 'trama-form-block';

    /** The event that leaves the page: back, or to an address, with the notification the next page shows. */
    public const string LEAVE_EVENT = 'trama-leave';

    /**
     * The values of the fields, nested as their names with a dot say. They
     * are what the person typed, and the browser may send anything here: see
     * FormContent::checked().
     *
     * @var array<array-key, mixed>
     */
    public array $formData = [];

    /** Whether the fields have the values they start with: empty, or read from the record. */
    #[Locked]
    public bool $filled = false;

    private FormContent $content;

    private FormRenderer $forms;

    private ExceptionHandler $exceptions;

    public function booted(FormContent $content, FormRenderer $forms, ExceptionHandler $exceptions): void
    {
        $this->content = $content;
        $this->forms = $forms;
        $this->exceptions = $exceptions;
    }

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  int  $position  its place among the blocks of its page that draw something
     * @param  string  $pageRoute  for a form that loads apart, the route its page was drawn on
     * @param  array<array-key, mixed>  $routeValues  the values of the address of the page, by their names
     * @param  string  $reference  the key of the reference it shares with other blocks, or the empty text
     * @param  bool  $waiting  whether it waits, as its skeleton, for its reference to be seen
     */
    public function mount(string $panelClass, string $pageClass, int $position, string $pageRoute = '', array $routeValues = [], string $reference = '', bool $waiting = false): void
    {
        $this->enter($panelClass, $pageClass, $position, $pageRoute, $routeValues, $reference, $waiting);
    }

    /** In the record, a form is known by its page and its place there. */
    protected function recordedAs(): string
    {
        return $this->pageClass.'::form('.$this->position.')';
    }

    /** The form itself, every field empty and disabled, and its buttons disabled. */
    protected function skeleton(array $params, string $loading): View
    {
        $fields = $this->fields();

        return $this->forms->render($fields, $this->actions(), $this->content->empty($fields), [], $this->key(), loading: $loading);
    }

    /** Asked again, the form shows its record as it is now, and what was typed is gone. */
    protected function reloading(): void
    {
        $this->filled = false;
        $this->resetErrorBag();
    }

    protected function draw(): View
    {
        $fields = $this->fields();
        $actions = $this->actions();

        if (! $this->filled) {
            $reference = $this->block()->reference;

            // Read once in this request for every block of the reference that loads here.
            $this->formData = $reference === null ? $this->content->empty($fields) : $this->content->of($fields, $this->recordOf($reference), $this->pageClass);
            $this->filled = true;
        }

        return $this->forms->render($fields, $actions, $this->content->checked($fields, $this->formData), $this->errors($fields), $this->key());
    }

    /**
     * The person pressed a submit, or Enter in a field of one line. The
     * submit is asked by its place among the actions of the form.
     *
     * @internal Called by Livewire.
     */
    public function submit(mixed $index = 0): void
    {
        $block = $this->block();
        $fields = $this->fields();
        $submit = is_int($index) ? ($this->actions()[$index] ?? null) : null;

        // Not a submit of this form, or a form that has not loaded: nothing was asked.
        if (! $submit instanceof SubmitAction || ! $this->filled) {
            return;
        }

        $this->resetErrorBag();
        $this->formData = $values = $this->content->checked($fields, $this->formData);

        // The presentation validation: the API still validates.
        $missing = $this->content->missing($fields, $values);

        if ($missing !== []) {
            foreach ($missing as $name) {
                $this->addError($this->errorKey($name), Texts::of('trama::form.required'));
            }

            return;
        }

        try {
            $step = $this->askOnce(fn (): mixed => ($submit->method)(
                $this->contextThatActs($block->reference === null ? null : $this->recordOf($block->reference), new FormData($values)),
                new NextStepFactory,
            ));
        } catch (BlockStopped) {
            // Its session ended while it worked, and its middleware sent the person elsewhere.
            return;
        } catch (ValidationException $invalid) {
            $this->markTheFields($fields, $invalid);

            return;
        } catch (ForbiddenException|NotFoundException|ConflictException $refused) {
            $this->notify(Notification::ofFailure($refused, $this->traceId()));

            return;
        } catch (LogicException $defect) {
            // A defect of the project, such as a refusal of Trama: it is for whoever writes the page.
            throw $defect;
        } catch (Throwable $failed) {
            // Anything else: the person is told something went wrong, with the code of the request, and the log has the rest.
            $this->exceptions->report($failed);
            $this->notify(Notification::ofFailure($failed, $this->traceId()));

            return;
        }

        if (! $step instanceof NextStep) {
            throw Answered::refusal("The submit [{$submit->label}] of a form of the page [{$this->pageClass}] has a method that", 'a next step', $step, 'It answers $nextStep->doNothing(), or another step of the factory of next steps.');
        }

        $this->take($step, $submit, $block);
    }

    /**
     * Takes the step the method of a submit answered. A step that leaves
     * carries its notification to the page it leads to. A step that stays
     * shows it here, and says what reloads: the blocks named, or every block
     * of the page, and always this form, which shows its record as the API
     * has it now, or is emptied when it has none.
     */
    private function take(NextStep $step, SubmitAction $submit, FormBlock $block): void
    {
        $where = "The submit [{$submit->label}] of a form of the page [{$this->pageClass}]";
        $positions = $this->placesOf($step, $where);

        if ($step instanceof OpenInPage) {
            $this->dispatch(self::LEAVE_EVENT, url: $this->make(PageAddresses::class)->of($this->panelOfTheBlock(), $step, $where), notification: $step->notification);

            return;
        }

        if ($step instanceof Back) {
            $this->dispatch(self::LEAVE_EVENT, back: true, notification: $step->notification);

            return;
        }

        if (! $step instanceof DoNothing) {
            throw new LogicException("{$where} answered a [".$step::class.'], a next step Trama does not know. A step is built with the factory of next steps.');
        }

        if ($block->reference === null) {
            // A form that creates starts again, empty.
            $this->formData = $this->content->empty($this->fields());
        } else {
            $positions[] = $this->position;
        }

        if ($step->pageReloaded) {
            $this->dispatch(self::RELOAD_EVENT);
        } else {
            foreach (array_unique($positions) as $position) {
                $this->dispatch(self::reloadEvent($position));
            }
        }

        if ($step->notification !== null) {
            $this->notify(Notification::said($step->notification));
        }
    }

    /**
     * The places, on the page, of the blocks a step names to reload. A case
     * no block of the page has is refused.
     *
     * @return list<int>
     */
    private function placesOf(NextStep $step, string $where): array
    {
        $blocks = $this->blocksOfThePage();
        $places = [];

        foreach ($step->blocksReloaded as $name) {
            $place = array_find_key($blocks, static fn (TableBlock|DisplayBlock|FormBlock $block): bool => $block->name === $name);

            if ($place === null) {
                $named = array_map(static fn (TableBlock|DisplayBlock|FormBlock $block): string => $block->name === null ? '' : PageLayout::nameOf($block->name), $blocks);
                $known = implode(', ', array_filter($named, static fn (string $name): bool => $name !== ''));
                $asked = PageLayout::nameOf($name);

                throw new LogicException("{$where} reloads the block [{$asked}], and the page has no block with that name. Its named blocks: ".($known === '' ? 'none' : $known).". A block is named with ->name({$asked}).");
            }

            $places[] = $place;
        }

        return $places;
    }

    /**
     * The API answered that the data is not valid: each field of the form is
     * marked with the messages the API wrote for it. A message for a field
     * the form does not have goes in a notification, with the message of the
     * API.
     *
     * @param  list<Field<object>>  $fields
     */
    private function markTheFields(array $fields, ValidationException $invalid): void
    {
        $names = array_map(static fn (Field $field): string => $field->name, $fields);
        $elsewhere = [];

        foreach ($invalid->error->fields as $name => $messages) {
            foreach ($messages as $message) {
                if (in_array($name, $names, true)) {
                    $this->addError($this->errorKey($name), $message);
                } else {
                    $elsewhere[] = $message;
                }
            }
        }

        // Nothing to mark, or something the form cannot mark: the person is told all the same.
        if ($elsewhere !== [] || array_intersect(array_keys($invalid->error->fields), $names) === []) {
            $this->notify(Notification::ofFailure($invalid, $this->traceId(), $elsewhere));
        }
    }

    /** Shows a notification on the page, which stays. */
    private function notify(Notification $notification): void
    {
        $this->dispatch(Notification::EVENT, ...$notification->payload());
    }

    /**
     * The messages under each field, by its name.
     *
     * @param  list<Field<object>>  $fields
     * @return array<string, list<string>>
     */
    private function errors(array $fields): array
    {
        $bag = $this->getErrorBag();
        $errors = [];

        foreach ($fields as $field) {
            $errors[$field->name] = $bag instanceof MessageBag ? array_values(array_filter($bag->get($this->errorKey($field->name)), is_string(...))) : [];
        }

        return $errors;
    }

    /** What the messages of a field are kept under. A dot of its name would be read as a path. */
    private function errorKey(string $name): string
    {
        return 'field:'.str_replace('.', '/', $name);
    }

    /** What tells the controls of this form from the ones of another form of the page. */
    private function key(): string
    {
        return "form{$this->position}-";
    }

    /** @return list<Field<object>> */
    private function fields(): array
    {
        return $this->content->fields($this->block(), $this->pageClass);
    }

    /** @return list<SubmitAction|CancelAction> */
    private function actions(): array
    {
        return $this->content->actions($this->block(), $this->pageClass);
    }

    /** The form this block is, asked of its page. */
    private function block(): FormBlock
    {
        $block = $this->blockOfThePage();

        if (! $block instanceof FormBlock) {
            throw new LogicException("The page [{$this->pageClass}] has no form at the place [{$this->position}] of its blocks any more.");
        }

        return $block;
    }
}
