{{--
    Values of a display written one after the other in the same place: side by side as many as fit, each with its
    label above it; one a line on a narrow screen. A value that is missing keeps its label and shows a short dash. In
    a skeleton, a grey bar in the size of each text. A value may have an avatar before its text: the two are columns, and the
    text breaks in its own, never under the avatar.
--}}
@php /** @var \Trama\Screen\Display\DisplayValuesViewData $data */ @endphp

<dl class="trama-display-values">
    @foreach ($data->values as $value)
        {{-- The label stays first, for a screen reader: under the value it is placed, not moved. --}}
        <div class="trama-display-value{{ $value->align === '' ? '' : ' '.$value->align }}{{ $value->labelBelow ? ' trama-label-below' : '' }}">
            <dt @class(['trama-display-label', 'fi-sr-only' => $value->labelHidden])>{{ $value->label }}</dt>
            @if ($value->content !== null)
                <dd class="trama-display-text {{ $value->classes }}">{{ $value->content }}</dd>
            @elseif ($value->avatar === null)
                <dd class="trama-display-text {{ $value->classes }}">@if ($data->skeleton)<span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span>@elseif ($value->missing)<span aria-hidden="true">{{ $value->text }}</span><span class="fi-sr-only">{{ $data->missingLabel }}</span>@elseif ($value->badge !== null)<span class="{{ $value->badge }}">{{ $value->text }}</span>@else{{ $value->text }}@endif</dd>
            @else
                <dd class="trama-display-text {{ $value->classes }} trama-with-avatar">{{ $value->avatar }}<span class="trama-with-avatar-text">@if ($data->skeleton)<span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span>@elseif ($value->missing)<span aria-hidden="true">{{ $value->text }}</span><span class="fi-sr-only">{{ $data->missingLabel }}</span>@elseif ($value->badge !== null)<span class="{{ $value->badge }}">{{ $value->text }}</span>@else{{ $value->text }}@endif</span></dd>
            @endif
        </div>
    @endforeach
</dl>
