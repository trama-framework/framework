<?php

declare(strict_types=1);

namespace Trama\Screen\Form;

/**
 * A colour the person picks, with the picker of the browser, beside the
 * colour written in hexadecimal ("#d73a4a"), which is its value.
 *
 * @extends Field<ColorFieldViewData>
 */
class ColorField extends Field
{
    public function view(): string
    {
        return 'trama::fields.color';
    }

    public function viewData(FieldViewData $field): ColorFieldViewData
    {
        return new ColorFieldViewData(field: $field);
    }
}
