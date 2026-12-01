{{--
    What surrounds the control of every field: its label and its errors.
    Ported from the field wrapper of Filament's forms package (inherited/README.md).

    $field  Trama\Screen\Form\FieldViewData
--}}
@props(['field'])

<div data-field-wrapper class="fi-fo-field">
    <div class="fi-fo-field-label-col">
        <div class="fi-fo-field-label-ctn">
            <label for="{{ $field->name }}" class="fi-fo-field-label">
                <span class="fi-fo-field-label-content">
                    {{ $field->label }}@if ($field->required && ! $field->disabled)<sup class="fi-fo-field-label-required-mark">*</sup>@endif
                </span>
            </label>
        </div>
    </div>

    <div class="fi-fo-field-content-col">
        {{ $slot }}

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
    </div>
</div>
