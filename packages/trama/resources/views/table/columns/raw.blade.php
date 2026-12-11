{{--
    One cell of a raw column: its pieces, one after the other, or a short dash for a cell with none.
--}}
@php /** @var \Trama\Screen\Table\RawCellViewData $data */ @endphp

@if ($data->pieces === null)<div class="fi-ta-text fi-ta-text-item fi-size-sm"><span class="trama-badge-missing" aria-hidden="true">{{ __('trama::display.missing') }}</span><span class="fi-sr-only">{{ __('trama::display.missing_label') }}</span></div>@else<div class="fi-ta-text fi-ta-text-item fi-size-sm trama-raw{{ $data->wraps ? ' trama-wrap' : '' }}">{{ $data->pieces }}</div>@endif
