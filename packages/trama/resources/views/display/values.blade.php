{{--
    Pieces with their labels, written one after the other in the same place: side by side as many as fit, each with
    its label above it, or below it; one a line on a narrow screen. In a skeleton, a grey bar in the place of each piece.
--}}
@php /** @var \Trama\Screen\Display\DisplayValuesViewData $data */ @endphp

<dl class="trama-display-values">
    @foreach ($data->values as $value)
        {{-- The label stays first, for a screen reader: under the piece it is placed, not moved. --}}
        <div class="trama-display-value{{ $value->below === '' ? '' : ' '.$value->below }}">
            <dt class="trama-display-label{{ $value->labelClasses === '' ? '' : ' '.$value->labelClasses }}">{{ $value->label }}</dt>
            <dd class="trama-display-text{{ $value->classes === '' ? '' : ' '.$value->classes }}">@if ($data->skeleton)<span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span>@else{{ $value->content }}@endif</dd>
        </div>
    @endforeach
</dl>
