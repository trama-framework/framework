<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use LogicException;

/**
 * Draws a field: builds what its view receives and hands it over as $data.
 *
 * @internal
 */
final readonly class FieldRenderer
{
    public function __construct(
        private Factory $view,
        private FieldAffixes $affixes,
    ) {}

    /**
     * @param  Field<object>  $field
     * @param  list<string>  $errors
     * @param  string  $path  where the value of the field lives on the server, like "formData.name"
     */
    public function render(Field $field, mixed $value, array $errors, string $path): View
    {
        // Only the filters of a table read the options of a source today. Anywhere else the select would show
        // no option, in silence: it is refused until a form knows how to read them.
        if ($field instanceof SelectField && ($from = $field->optionsSource()) !== null && ! $field->areOptionsRead()) {
            throw new LogicException("The select [{$field->name}], at [{$path}], takes its options from [{$from->sourceClass}], and only the filters of a table read the options of a source. In a form, write them with options([...]).");
        }

        // A field that is edited has no format(): what is formatted there is the data that goes back.
        if ($field instanceof SelectField && $field->resolvedFormat() !== null && $field->optionsSource() === null) {
            throw SelectField::formatsAWrittenList($field, "The field at [{$path}] is");
        }

        /** @var view-string $view The analyser does not see the views of a package or of a project. */
        $view = $field->resolvedView();

        [$prefix, $suffix] = $this->affixes->of($field);

        return $this->view->make($view, [
            'data' => $field->viewData(new FieldViewData(
                name: $field->name,
                label: $field->resolvedLabel(),
                value: $value,
                required: $field->isRequired(),
                disabled: $field->isDisabled(),
                errors: $errors,
                binding: new FieldBinding($path),
                hint: $field->resolvedHint(),
                prefix: $prefix,
                suffix: $suffix,
            )),
        ]);
    }
}
