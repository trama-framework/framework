{{--
    A display: the pieces of its record one under the other, and the sections, rows and stacks that arrange them,
    drawn with the view of the blocks of a page, the pieces in them drawn already. It draws no frame: a section is the
    box. The skeleton of a display that loads apart is laid out the same, with a grey bar where each text will be.
--}}
@php /** @var \Trama\Screen\Display\DisplayViewData $data */ @endphp

<div @class(['trama-display', 'trama-skeleton' => $data->loading !== null, $data->verticalAlignment => $data->verticalAlignment !== '']) @if ($data->loading !== null) aria-busy="true" @endif>
    @if ($data->loading !== null)
        <x-trama::loading :loading="$data->loading" />
    @endif
    <div class="trama-display-content{{ $data->gap === '' ? '' : ' '.$data->gap }}">
        @include('trama::page.blocks', ['blocks' => $data->content])
    </div>
</div>
