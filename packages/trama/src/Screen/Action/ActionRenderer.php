<?php

declare(strict_types=1);

namespace Trama\Screen\Action;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldRenderer;
use Trama\Texts;

/**
 * Draws the buttons of actions, in a row of a table and in a block of
 * actions, and the modal of an action: the one drawing of each, on a page
 * and in the gallery.
 *
 * @internal
 */
final readonly class ActionRenderer
{
    public function __construct(
        private Factory $view,
        private FieldRenderer $fields,
    ) {}

    /**
     * The buttons, side by side. Written here, as text already escaped, and
     * not by a view: in a table it is repeated for every row.
     *
     * @param  list<ActionButtonViewData>  $buttons
     */
    public function buttons(array $buttons): HtmlString
    {
        $html = '';

        foreach ($buttons as $button) {
            $content = ($button->icon?->toHtml() ?? '').'<span>'.e($button->label).'</span>';

            $html .= $button->href !== null
                ? '<a class="fi-btn fi-size-sm trama-action trama-action-link" href="'.e($button->href).'">'.$content.'</a>'
                : '<button type="button" class="fi-btn fi-size-sm trama-action" '.$button->call?->writeClickAttribute()->toHtml().'>'.$content.'</button>';
        }

        return new HtmlString('<div class="trama-actions">'.$html.'</div>');
    }

    /**
     * The modal of an action: its heading, its message, its fields with what
     * was typed and the messages of each, and the buttons to confirm and to
     * cancel.
     *
     * @param  list<Field<object>>  $fields
     * @param  array<string, mixed>  $values  what the fields hold, nested as their names with a dot say
     * @param  array<string, list<string>>  $errors  the messages under each field, by its name
     * @param  string  $id  what names the modal and its fields on the page
     * @param  string  $path  where the values live on the server: the property of the component that holds them
     */
    public function modal(string $heading, ?string $message, array $fields, array $values, array $errors, string $confirm, string $id, string $path = 'actionData'): Htmlable
    {
        $drawn = [];

        foreach ($fields as $field) {
            $drawn[] = new HtmlString($this->fields->render(
                field: $field,
                value: Arr::get($values, $field->name),
                errors: $errors[$field->name] ?? [],
                path: "{$path}.{$field->name}",
                id: "{$id}-".str_replace('.', '-', $field->name),
            )->render());
        }

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::action.modal';

        return new HtmlString($this->view->make($view, ['data' => new ActionModalViewData($id, $heading, $message, $drawn, $confirm, Texts::of('trama::form.cancel'))])->render());
    }
}
