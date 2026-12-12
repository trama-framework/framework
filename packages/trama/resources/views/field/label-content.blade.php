{{--
    The text of the label of a field, with the mark of a required field: the same in the column of the label of a
    field, beside a checkbox, in the legend of a radio and in the skeleton of a filter.

    $field  Trama\Screen\Form\FieldViewData, or null in a skeleton
    $text   in a skeleton, the label alone

    A view included, not a component: it is drawn once for every field, and an include costs less.
--}}
@php
    $field ??= null;
    $text ??= null;
@endphp
<span class="fi-fo-field-label-content{{ $field === null || $field->labelClasses === '' ? '' : ' '.$field->labelClasses }}">{{ $field === null ? $text : ($field->labelContent ?? $field->label) }}@if ($field !== null && $field->required && ! $field->disabled)<sup class="fi-fo-field-label-required-mark">*</sup>@endif</span>
