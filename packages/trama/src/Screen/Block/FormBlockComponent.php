<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use LogicException;
use Trama\Data\AsSeen;
use Trama\Data\FormData;
use Trama\Screen\Action\CancelAction;
use Trama\Screen\Action\SubmitAction;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FormContent;
use Trama\Screen\Form\FormRenderer;
use Trama\Screen\NextStep\DoNothing;
use Trama\Screen\NextStep\NextStepFactory;
use Trama\Screen\Notification\Notification;
use Trama\Screen\Page\Page;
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
 * again for the method of a submit. Of the record the form keeps one thing,
 * its version as the person saw it: the method of a submit is handed the
 * record as it is now with that version, so a write sends it, and the API
 * refuses it over a record another person changed meanwhile. The fields and
 * the buttons are functions of the page, asked of the page in every request.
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
    use TakesNextSteps;

    public const string NAME = 'trama-form-block';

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

    /**
     * The version of the record when the form read it, the one the person
     * saw: what a write sends. Null for a form with no record, or a record
     * with no version.
     */
    #[Locked]
    public ?string $seenVersion = null;

    private FormContent $content;

    private FormRenderer $forms;

    private AsSeen $asSeen;

    public function booted(FormContent $content, FormRenderer $forms, AsSeen $asSeen): void
    {
        $this->content = $content;
        $this->forms = $forms;
        $this->asSeen = $asSeen;
    }

    /**
     * @param  class-string<Panel>  $panelClass
     * @param  class-string<Page>  $pageClass
     * @param  int  $position  its place among the blocks of its page that draw something
     * @param  string  $pageRoute  for a form that loads apart, the route its page was drawn on
     * @param  array<array-key, mixed>  $routeValues  the values of the address of the page, by their names
     * @param  string  $reference  the key of the reference it shares with other blocks, or the empty text
     * @param  bool  $waiting  whether it waits, as its skeleton, for its reference to be seen
     * @param  string  $layer  OVER on a page opened over another, the empty text otherwise
     * @param  int  $opener  on a page opened over another, the place of the block under it that opened it
     */
    public function mount(string $panelClass, string $pageClass, int $position, string $pageRoute = '', array $routeValues = [], string $reference = '', bool $waiting = false, string $layer = '', int $opener = -1): void
    {
        $this->enter($panelClass, $pageClass, $position, $pageRoute, $routeValues, $reference, $waiting, $layer, $opener);
    }

    /** In the record, a form is known by its page and its place there. */
    protected function recordedAs(): string
    {
        return $this->pageClass.'::form('.$this->position.')';
    }

    /** The form itself, every field empty and disabled, and its buttons disabled. */
    protected function skeleton(array $params, string $loading): View
    {
        $layout = $this->layout();

        return $this->forms->render($layout, $this->actions(), $this->content->empty(FormContent::flat($layout)), [], $this->key(), loading: $loading, home: $this->home());
    }

    /** Asked again, the form shows its record as it is now, and what was typed is gone. */
    protected function reloading(): void
    {
        $this->filled = false;
        $this->resetErrorBag();
    }

    protected function draw(): View
    {
        $layout = $this->layout();
        $fields = FormContent::flat($layout);
        $actions = $this->actions();

        if (! $this->filled) {
            $reference = $this->block()->reference;

            // Read once in this request for every block of the reference that loads here.
            $record = $reference === null ? null : $this->recordOf($reference);
            $this->formData = $record === null ? $this->content->empty($fields) : $this->content->of($fields, $record, $this->pageClass);
            $this->seenVersion = $record?->meta->version;
            $this->filled = true;
        }

        return $this->forms->render($layout, $actions, $this->content->checked($fields, $this->formData), $this->errorsOf($fields, $this->errorKey(...)), $this->key(), home: $this->home());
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

        $where = "The submit [{$submit->label}] of a form of the page [{$this->pageClass}]";
        $step = $this->answerOf(
            fn (): mixed => ($submit->method)(
                // The record as it is now, with the version the person saw: a write over another person's change is refused by the API.
                $this->contextThatActs($block->reference === null ? null : $this->asSeen->of($this->recordOf($block->reference), $this->seenVersion), new FormData($values)),
                new NextStepFactory,
            ),
            $fields,
            $this->errorKey(...),
            $where,
        );

        if ($step === null) {
            return;
        }

        // A form that creates, and stays, starts again, empty; a form with a record reloads, and shows it as the API has it now.
        if ($step instanceof DoNothing && $block->reference === null) {
            $this->formData = $this->content->empty($fields);
        }

        $this->take($step, $where, $block->reference !== null);
    }

    /** What the messages of a field are kept under. A dot of its name would be read as a path. */
    private function errorKey(string $name): string
    {
        return 'field:'.str_replace('.', '/', $name);
    }

    /** What tells the controls of this form from the ones of another form of the page. */
    private function key(): string
    {
        return ($this->layer === '' ? '' : "{$this->layer}-")."form{$this->position}-";
    }

    /** @return list<Field<object>> */
    private function fields(): array
    {
        return $this->content->fields($this->block(), $this->pageClass);
    }

    /** @return list<Field<object>|TabsBlock> the fields, and the tabs that hold some of them */
    private function layout(): array
    {
        return $this->content->layout($this->block(), $this->pageClass);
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
