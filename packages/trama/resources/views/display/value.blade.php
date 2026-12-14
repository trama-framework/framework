{{--
    A piece with its label: the label above what the piece draws, or below it. The two are a term and its description,
    so a screen reader says the label with what it names, wherever the piece stands. In a skeleton, a grey bar in the
    place of the piece.
--}}
@php /** @var \Trama\Screen\Display\DisplayValueViewData $data */ @endphp

{{-- The label stays first, for a screen reader: under the piece it is placed, not moved. --}}
<dl class="trama-display-value{{ $data->below === '' ? '' : ' '.$data->below }}">
    <dt class="trama-display-label{{ $data->labelClasses === '' ? '' : ' '.$data->labelClasses }}">{{ $data->label }}</dt>
    <dd class="trama-display-text{{ $data->classes === '' ? '' : ' '.$data->classes }}">@if ($data->skeleton)<span class="trama-skeleton-bar" aria-hidden="true">&nbsp;</span>@else{{ $data->content }}@endif</dd>
</dl>
