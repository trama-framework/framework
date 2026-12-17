<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Trama\Screen\Action\CancelAction;
use Trama\Screen\Action\SubmitAction;
use Trama\Screen\Block\Tab;
use Trama\Screen\Block\TabsBlock;
use Trama\Screen\Page\TabsViewData;
use Trama\Texts;

/**
 * Draws a form: its fields, one under the other, each with its value and
 * its errors, the tabs that hold some of them, and its buttons. The one
 * drawing of a form, on a page and in the gallery. Its skeleton is the same
 * form with every field empty and disabled, and its buttons disabled.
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
     * @param  list<Field<object>|TabsBlock>  $fields  the fields, and the tabs that hold some of them, checked already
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
        $drawn = $this->drawn($fields, $values, $errors, $key, $path, $loading !== null);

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

    /**
     * Each field drawn, and tabs drawn with the fields of each tab. Tabs
     * open on the tab that holds the first field marked, and are drawn anew
     * when the fields marked change, so that tab opens after an answer.
     *
     * @param  list<Field<object>|TabsBlock>  $layout
     * @param  array<string, mixed>  $values
     * @param  array<string, list<string>>  $errors
     * @return list<Htmlable>
     */
    private function drawn(array $layout, array $values, array $errors, string $key, string $path, bool $skeleton): array
    {
        $drawn = [];

        foreach ($layout as $item) {
            if ($item instanceof Field) {
                $drawn[] = new HtmlString($this->fields->render(
                    field: $skeleton ? $item->disabled() : $item,
                    value: Arr::get($values, $item->name),
                    errors: $errors[$item->name] ?? [],
                    path: "{$path}.{$item->name}",
                    id: $key.str_replace('.', '-', $item->name),
                )->render());

                continue;
            }

            $contents = [];
            $open = null;

            foreach ($item->tabs as $index => $tab) {
                /** @var list<Field<object>|TabsBlock> $inside checked already */
                $inside = $tab instanceof Tab ? $tab->items : [];
                $contents[] = $this->drawn($inside, $values, $errors, $key, $path, $skeleton);
                $marked = array_filter(FormContent::flat($inside), static fn (Field $field): bool => ($errors[$field->name] ?? []) !== []);
                $open ??= $marked === [] ? null : $index;
            }

            $marked = array_keys(array_filter($errors, static fn (array $messages): bool => $messages !== []));

            /** @var view-string $view */
            $view = 'trama::page.tabs';

            $drawn[] = new HtmlString($this->view->make($view, ['tabs' => TabsViewData::of(
                $item->labels(),
                $contents,
                $open ?? 0,
                key: $key.'tabs-'.md5(implode('|', $item->labels()).'#'.implode('|', $marked)),
            )])->render());
        }

        return $drawn;
    }
}
