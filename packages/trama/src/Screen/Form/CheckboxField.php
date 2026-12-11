<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * A yes or no: a box the person ticks, with its label beside it. Its value is
 * true or false.
 *
 * @extends Field<CheckboxFieldViewData>
 */
class CheckboxField extends Field
{
    public function view(): string
    {
        return 'trama::fields.checkbox';
    }

    public function viewData(FieldViewData $field): CheckboxFieldViewData
    {
        return new CheckboxFieldViewData(field: $field);
    }
}
