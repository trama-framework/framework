{{--
    The errors of a field, under it: one in a paragraph, several in a list, named by the id the control points to with
    aria-describedby.

    $field  Trama\Screen\Form\FieldViewData
--}}
@if (count($field->errors) === 1)
    <p id="{{ $field->name }}-error" data-validation-error class="fi-fo-field-wrp-error-message">
        {{ $field->errors[0] }}
    </p>
@elseif (count($field->errors) > 1)
    <ul id="{{ $field->name }}-error" data-validation-error class="fi-fo-field-wrp-error-list">
        @foreach ($field->errors as $error)
            <li class="fi-fo-field-wrp-error-message">{{ $error }}</li>
        @endforeach
    </ul>
@endif
