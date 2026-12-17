{{--
    A field of Markdown: its label and its errors around tabs, Write and Preview, drawn by the view of tabs. Write
    holds a text area; Preview, the text as the panel will show it, drawn by the server each time the tab is seen.

    $data  MarkdownFieldViewData
--}}
@php /** @var \Trama\Screen\Form\MarkdownFieldViewData $data */ @endphp

<x-trama::fields.wrapper :field="$data->field">
    @include('trama::page.tabs', ['tabs' => $data->tabs])
</x-trama::fields.wrapper>
