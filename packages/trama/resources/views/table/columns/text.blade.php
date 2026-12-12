{{--
    One cell of a text column: its text, or what is drawn in its place, its badge or the short dash of a missing one.
    Ported from the text column of Filament's tables package (inherited/README.md).
--}}
@php /** @var \Trama\Screen\Table\TextCellViewData $data */ @endphp

<div class="fi-ta-text fi-ta-text-item fi-size-sm{{ $data->classes === '' ? '' : ' '.$data->classes }}">@if ($data->content !== null){{ $data->content }}@else{{ $data->text }}@endif</div>
