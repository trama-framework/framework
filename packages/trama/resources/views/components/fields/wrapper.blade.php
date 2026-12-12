{{--
    What surrounds the control of every field: its label, its (i), and its errors.
    Ported from the field wrapper of Filament's forms package (inherited/README.md).

    $field  Trama\Screen\Form\FieldViewData
    $note   optional: what Trama says of the field, in the tooltip of its (i)
--}}
@props(['field', 'note' => null])

<div data-field-wrapper @class(['fi-fo-field', 'trama-label-inside' => $field->labelInside])>
    {{-- With the label inside the box, it is still the label of the control for a screen reader. --}}
    <div @class(['fi-fo-field-label-col', 'fi-sr-only' => $field->labelInside])>
        <div class="fi-fo-field-label-ctn">
            <label for="{{ $field->name }}" class="fi-fo-field-label">
                <span class="fi-fo-field-label-content{{ $field->labelClasses === '' ? '' : ' '.$field->labelClasses }}">
                    {{ $field->labelContent ?? $field->label }}@if ($field->required && ! $field->disabled)<sup class="fi-fo-field-label-required-mark">*</sup>@endif
                </span>
            </label>

            @unless ($field->labelInside)
                <x-trama::fields.hint :field="$field" :note="$note" />
            @endunless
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
