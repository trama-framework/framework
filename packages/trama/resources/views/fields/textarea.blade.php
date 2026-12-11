{{--
    A field of many lines of text: it shows its number of lines, the person may pull it taller, and a longer text
    scrolls inside it. In the box of the text input inherited from Filament (inherited/README.md).
--}}
@php /** @var \Trama\Screen\Form\TextAreaFieldViewData $data */ @endphp

<x-trama::fields.wrapper :field="$data->field">
    <x-trama-inherited::input.wrapper
        :disabled="$data->field->disabled"
        :valid="$data->field->errors === []"
        class="fi-fo-text-input trama-textarea"
    >
        <textarea
            id="{{ $data->field->name }}"
            class="fi-input"
            rows="{{ $data->rows }}"
            @if ($data->placeholder !== null) placeholder="{{ $data->placeholder }}" @endif
            @if ($data->field->errors !== []) aria-invalid="true" aria-describedby="{{ $data->field->name }}-error" @endif
            {{ $data->field->binding->writeInputAttribute() }}
            @required($data->field->required && ! $data->field->disabled)
            @disabled($data->field->disabled)
        ></textarea>
    </x-trama-inherited::input.wrapper>
</x-trama::fields.wrapper>
