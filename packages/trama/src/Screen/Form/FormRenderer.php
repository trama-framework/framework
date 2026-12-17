<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Trama\Screen\Action\CancelAction;
use Trama\Screen\Action\SubmitAction;
use Trama\Texts;

/**
 * Draws a form: its fields, one under the other, each with its value and
 * its errors, and its buttons. The one drawing of a form, on a page and in
 * the gallery. Its skeleton is the same form with every field empty and
 * disabled, and its buttons disabled.
 *
 * @internal
 */
final readonly class FormRenderer
{
    public function __construct(
        private Factory $view,
        private FieldRenderer $fields,
    ) {}

    /**
     * @param  list<Field<object>>  $fields
     * @param  list<SubmitAction|CancelAction>  $actions
     * @param  array<string, mixed>  $values  the values the form holds, nested as the names with a dot say
     * @param  array<string, list<string>>  $errors  the messages under each field, by its name
     * @param  string  $key  what tells the controls of this form from the ones of another on the same page
     * @param  string  $path  where the values live on the server: the property of the component that holds them
     * @param  ?string  $loading  for a skeleton, what a screen reader hears; null for the form itself
     * @param  string  $home  the home of the panel, from the root of the site: where a cancel leads when there is no page of the panel to go back to; the empty text outside a panel
     */
    public function render(array $fields, array $actions, array $values, array $errors, string $key, string $path = 'formData', ?string $loading = null, string $home = ''): View
    {
        $drawn = [];

        foreach ($fields as $field) {
            $drawn[] = new HtmlString($this->fields->render(
                field: $loading === null ? $field : $field->disabled(),
                value: Arr::get($values, $field->name),
                errors: $errors[$field->name] ?? [],
                path: "{$path}.{$field->name}",
                id: $key.str_replace('.', '-', $field->name),
            )->render());
        }

        $buttons = [];
        $firstSubmit = null;

        foreach ($actions as $index => $action) {
            $submits = $action instanceof SubmitAction;
            $firstSubmit ??= $submits ? $index : null;

            $buttons[] = new FormActionViewData(
                label: $action instanceof SubmitAction ? $action->label : Texts::of('trama::form.cancel'),
                submits: $submits,
                index: $index,
                first: $submits && $firstSubmit === $index,
            );
        }

        /** @var view-string $view The analyser does not see the views of a package. */
        $view = 'trama::form.index';

        return $this->view->make($view, ['data' => new FormViewData($drawn, $buttons, $firstSubmit ?? 0, $loading, $home)]);
    }
}
