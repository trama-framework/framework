{{--
    A yes or no: the box of the checkbox inherited from Filament (inherited/README.md), with its label beside it, and
    its errors under it.
--}}
@php /** @var \Trama\Screen\Form\CheckboxFieldViewData $data */ @endphp

<div data-field-wrapper class="fi-fo-field trama-choice-field">
    <div class="trama-choice-line">
    <label for="{{ $data->field->name }}" class="trama-choice">
        <input
            type="checkbox"
            id="{{ $data->field->name }}"
            @class(['fi-checkbox-input', 'fi-invalid' => $data->field->errors !== []])
            @if ($data->field->errors !== []) aria-invalid="true" aria-describedby="{{ $data->field->name }}-error" @endif
            {{ $data->field->binding->writeInputAttribute() }}
            @required($data->field->required && ! $data->field->disabled)
            @disabled($data->field->disabled)
        />
        <span class="fi-fo-field-label-content{{ $data->field->labelClasses === '' ? '' : ' '.$data->field->labelClasses }}">{{ $data->field->labelContent ?? $data->field->label }}@if ($data->field->required && ! $data->field->disabled)<sup class="fi-fo-field-label-required-mark">*</sup>@endif</span>
    </label>
    {{-- The (i) stands beside the label, out of it: a click on it does not tick the box. --}}
    <x-trama::fields.hint :field="$data->field" />
    </div>

    @foreach ($data->field->errors as $error)
        <p @if ($loop->first) id="{{ $data->field->name }}-error" @endif data-validation-error class="fi-fo-field-wrp-error-message">{{ $error }}</p>
    @endforeach
</div>
