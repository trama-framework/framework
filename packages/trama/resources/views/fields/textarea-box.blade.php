{{--
    The box of a text area and the text area in it: of a text area, and of the tab Write of a field of Markdown.
    $browserChecksIt says whether the browser refuses to send it empty when it is required. A text area in a tab
    may be hidden when the form is sent, and a browser cannot show its message on what is hidden: there, a required
    one is said to a screen reader, and the form checks it.

    $data             TextAreaFieldViewData
    $browserChecksIt  bool
--}}
@php /** @var \Trama\Screen\Form\TextAreaFieldViewData $data */ @endphp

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
        @if ($browserChecksIt)
            @required($data->field->required && ! $data->field->disabled)
        @elseif ($data->field->required && ! $data->field->disabled)
            aria-required="true"
        @endif
        @disabled($data->field->disabled)
    ></textarea>
</x-trama-inherited::input.wrapper>
