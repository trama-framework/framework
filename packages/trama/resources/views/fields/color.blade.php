{{--
    A colour: the picker of the browser, and the colour written in hexadecimal beside it, in the box of the text input
    inherited from Filament (inherited/README.md). Both are bound to the same value.
--}}
@php /** @var \Trama\Screen\Form\ColorFieldViewData $data */ @endphp

<x-trama::fields.wrapper :field="$data->field">
    <x-trama-inherited::input.wrapper
        :disabled="$data->field->disabled"
        :valid="$data->field->errors === []"
        class="fi-fo-text-input trama-color-field"
    >
        <input type="color" class="trama-color-picker" aria-hidden="true" tabindex="-1" {{ $data->field->binding->writeInputAttribute() }} @disabled($data->field->disabled) />
        <input
            type="text"
            id="{{ $data->field->name }}"
            class="fi-input"
            placeholder="#000000"
            spellcheck="false"
            @if ($data->field->errors !== []) aria-invalid="true" aria-describedby="{{ $data->field->name }}-error" @endif
            {{ $data->field->binding->writeInputAttribute() }}
            @required($data->field->required && ! $data->field->disabled)
            @disabled($data->field->disabled)
        />
    </x-trama-inherited::input.wrapper>
</x-trama::fields.wrapper>
