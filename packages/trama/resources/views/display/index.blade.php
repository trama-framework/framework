{{--
    A display: its values, laid out in columns and sections drawn with the view of the blocks of a page, the values
    in them drawn already. A display that holds a section draws no frame of its own: its sections are its cards. The
    skeleton of a display that loads apart is laid out the same, with a grey bar where each text will be.
--}}
@php /** @var \Trama\Screen\Display\DisplayViewData $data */ @endphp

<div @class(['trama-display', 'trama-skeleton' => $data->loading !== null, 'trama-display-unframed' => ! $data->framed, 'trama-vertical-align-'.$data->verticalAlignment => $data->verticalAlignment !== 'top']) @if ($data->loading !== null) aria-busy="true" @endif>
    @if ($data->loading !== null)
        <span class="fi-sr-only" role="status">{{ $data->loading }}</span>
    @endif
    <div class="trama-display-content">
        @include('trama::page.blocks', ['blocks' => $data->content])
    </div>
</div>
