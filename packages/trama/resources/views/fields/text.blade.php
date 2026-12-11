{{--
    A field of one line of text.
    Ported from the text input of Filament's forms package (inherited/README.md).
--}}
@php /** @var \Trama\Screen\Form\TextFieldViewData $data */ @endphp

<x-trama::fields.wrapper :field="$data->field">
    <x-trama-inherited::input.wrapper
        :disabled="$data->field->disabled"
        :valid="$data->field->errors === []"
        :prefix="$data->field->prefix"
        :suffix="$data->field->suffix"
        class="fi-fo-text-input"
    >
        <input
            type="{{ $data->type }}"
            @if ($data->type === 'password') autocomplete="current-password" @endif
            id="{{ $data->field->name }}"
            class="fi-input"
            @if ($data->placeholder !== null || $data->field->labelInside) placeholder="{{ $data->placeholder ?? $data->field->label }}" @endif
            @if ($data->field->errors !== []) aria-invalid="true" aria-describedby="{{ $data->field->name }}-error" @endif
            {{ $data->field->binding->writeInputAttribute() }}
            @required($data->field->required && ! $data->field->disabled)
            @disabled($data->field->disabled)
        />
        @if ($data->field->labelInside)
            <x-trama::fields.hint :field="$data->field" />
        @endif
    </x-trama-inherited::input.wrapper>
</x-trama::fields.wrapper>
