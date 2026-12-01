{{--
    A field of one line of text.
    Ported from the text input of Filament's forms package (inherited/README.md).
--}}
@php /** @var \Trama\Screen\Form\TextFieldViewData $data */ @endphp

<x-trama::fields.wrapper :field="$data->field">
    <x-trama-inherited::input.wrapper
        :disabled="$data->field->disabled"
        :valid="$data->field->errors === []"
        class="fi-fo-text-input"
    >
        <input
            type="text"
            id="{{ $data->field->name }}"
            class="fi-input"
            @if ($data->placeholder !== null) placeholder="{{ $data->placeholder }}" @endif
            @if ($data->field->errors !== []) aria-invalid="true" aria-describedby="{{ $data->field->name }}-error" @endif
            {{ $data->field->binding->writeInputAttribute() }}
            @required($data->field->required && ! $data->field->disabled)
            @disabled($data->field->disabled)
        />
    </x-trama-inherited::input.wrapper>
</x-trama::fields.wrapper>
