{{--
    One choice of a short list, every option in sight: a group with its label as its legend, a round button of the
    radio inherited from Filament (inherited/README.md) for each option, and its errors under it. Drawn as buttons side
    by side when $buttons is true. With its label inside, the label is read by assistive technology only.
--}}
@php
    /** @var \Trama\Screen\Form\SelectFieldViewData $data */
    $buttons ??= false;
@endphp

<fieldset data-field-wrapper class="fi-fo-field trama-choice-field" @if ($data->field->errors !== []) aria-describedby="{{ $data->field->name }}-error" @endif>
    {{-- With its label inside, as a filter whose labels stand inside the fields: the label is read, not seen. --}}
    <legend @class(['fi-fo-field-label trama-choice-line', 'fi-sr-only' => $data->field->labelInside])>
        <span class="fi-fo-field-label-content{{ $data->field->labelClasses === '' ? '' : ' '.$data->field->labelClasses }}">{{ $data->field->labelContent ?? $data->field->label }}@if ($data->field->required && ! $data->field->disabled)<sup class="fi-fo-field-label-required-mark">*</sup>@endif</span>
        <x-trama::fields.hint :field="$data->field" />
    </legend>

    <div @class(['trama-choices', 'trama-choice-buttons' => $buttons])>
        @foreach ($data->options as $option)
            <label for="{{ $data->field->name }}-{{ $loop->index }}" class="trama-choice">
                <input
                    type="radio"
                    id="{{ $data->field->name }}-{{ $loop->index }}"
                    name="{{ $data->field->name }}"
                    value="{{ $option->value }}"
                    @class(['fi-radio-input', 'fi-invalid' => $data->field->errors !== []])
                    {{ $data->field->binding->writeInputAttribute() }}
                    @required($data->field->required && ! $data->field->disabled)
                    @disabled($data->field->disabled)
                />
                <span>{{ $option->label }}</span>
            </label>
        @endforeach
    </div>

    @foreach ($data->field->errors as $error)
        <p @if ($loop->first) id="{{ $data->field->name }}-error" @endif data-validation-error class="fi-fo-field-wrp-error-message">{{ $error }}</p>
    @endforeach
</fieldset>
