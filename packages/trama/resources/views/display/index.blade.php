{{--
    A display: a list of values, each with its label above it. On a narrow
    screen one value a line; on a wide one, as many side by side as fit. A
    value that is missing keeps its label and shows a short dash. The skeleton
    of a display that loads apart has the same labels, and a grey bar in the
    size of each text. A value may have an avatar before its text.
--}}
@php /** @var \Trama\Screen\Display\DisplayViewData $data */ @endphp

<div @class(['trama-display', 'trama-skeleton' => $data->loading !== null]) @if ($data->loading !== null) aria-busy="true" @endif>
    @if ($data->loading !== null)
        <span class="fi-sr-only" role="status">{{ $data->loading }}</span>
    @endif
    <dl class="trama-display-values">
        @foreach ($data->values as $value)
            <div @class(['trama-display-value', 'trama-display-value-wide' => $value->wide])>
                <dt class="trama-display-label">{{ $value->label }}</dt>
                <dd class="trama-display-text {{ $value->classes }}">@if ($data->loading !== null)<span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span>@elseif ($value->missing){{ $value->avatar }}<span aria-hidden="true">{{ $value->text }}</span><span class="fi-sr-only">{{ $data->missingLabel }}</span>@elseif ($value->badge !== null){{ $value->avatar }}<span class="{{ $value->badge }}">{{ $value->text }}</span>@else{{ $value->avatar }}{{ $value->text }}@endif</dd>
            </div>
        @endforeach
    </dl>
</div>
