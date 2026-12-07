<?php

declare(strict_types=1);

namespace Trama\Tests\Fixtures\Filters;

use Trama\Screen\Form\Field;
use Trama\Screen\Form\FieldViewData;

/**
 * A field of a project that is neither a text nor a select: it cannot be a filter.
 *
 * @extends Field<FieldViewData>
 */
final class ToggleField extends Field
{
    public function view(): string
    {
        return 'acme::toggle';
    }

    public function viewData(FieldViewData $field): FieldViewData
    {
        return $field;
    }
}
