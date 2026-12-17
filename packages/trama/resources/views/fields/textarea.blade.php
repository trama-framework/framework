{{--
    A field of many lines of text: it shows its number of lines, the person may pull it taller, and a longer text
    scrolls inside it. In the box of the text input inherited from Filament (inherited/README.md).
--}}
@php /** @var \Trama\Screen\Form\TextAreaFieldViewData $data */ @endphp

<x-trama::fields.wrapper :field="$data->field">
    @include('trama::fields.textarea-box', ['data' => $data, 'browserChecksIt' => true])
</x-trama::fields.wrapper>
