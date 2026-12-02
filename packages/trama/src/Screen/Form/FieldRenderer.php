<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

/**
 * Draws a field: builds what its view receives and hands it over as $data.
 *
 * @internal
 */
final readonly class FieldRenderer
{
    public function __construct(private Factory $view) {}

    /**
     * @param  Field<object>  $field
     * @param  list<string>  $errors
     * @param  string  $path  where the value of the field lives on the server, like "formData.name"
     */
    public function render(Field $field, mixed $value, array $errors, string $path): View
    {
        /** @var view-string $view The analyser does not see the views of a package or of a project. */
        $view = $field->resolvedView();

        return $this->view->make($view, [
            'data' => $field->viewData(new FieldViewData(
                name: $field->name,
                label: $field->resolvedLabel(),
                value: $value,
                required: $field->isRequired(),
                disabled: $field->isDisabled(),
                errors: $errors,
                binding: new FieldBinding($path),
            )),
        ]);
    }
}
