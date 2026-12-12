{{--
    One cell of a raw column: its pieces, one after the other, or a short dash for a cell with none.
--}}
@php /** @var \Trama\Screen\Table\RawCellViewData $data */ @endphp

@if ($data->pieces === null)<div class="fi-ta-text fi-ta-text-item fi-size-sm">{!! \Trama\Screen\Piece\Missing::muted() !!}</div>@else<div class="fi-ta-text fi-ta-text-item fi-size-sm trama-raw{{ $data->wrap === '' ? '' : ' '.$data->wrap }}">{{ $data->pieces }}</div>@endif
