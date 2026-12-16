{{--
    One cell of a column of a value: what its piece drew, its text, its badge or the short dash of a missing one.
    Ported from the text column of Filament's tables package (inherited/README.md).
--}}
@php /** @var \Trama\Screen\Table\TextCellViewData $data */ @endphp

<div class="fi-ta-text fi-ta-text-item fi-size-sm{{ $data->classes === '' ? '' : ' '.$data->classes }}">{{ $data->content }}</div>
