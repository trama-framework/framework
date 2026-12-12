{{--
    One cell of a text column: its text, or drawn as a badge.
    Ported from the text column of Filament's tables package (inherited/README.md).
--}}
@php /** @var \Trama\Screen\Table\TextCellViewData $data */ @endphp

<div class="fi-ta-text fi-ta-text-item fi-size-sm{{ $data->wraps ? ' trama-wrap' : '' }}{{ $data->color === null ? '' : ' '.$data->color }}">@if ($data->badge === null && ! $data->missing){{ $data->text }}@elseif ($data->missing || $data->badge === \Trama\Screen\Table\TextCellViewData::MISSING)<span class="trama-badge-missing" aria-hidden="true">{{ __('trama::display.missing') }}</span><span class="fi-sr-only">{{ __('trama::display.missing_label') }}</span>@else<span class="{{ $data->badge }}">{{ $data->text }}</span>@endif</div>
