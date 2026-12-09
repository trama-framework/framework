{{--
    The pagination of a table: numbers and a total, or previous and next.
    Ported from the pagination of Filament's support package (inherited/README.md).
    Written with little indentation: it goes with every update of a table, and the spaces were a third of what it weighed.
--}}
@php
    /** @var \Trama\Screen\Table\PaginationViewData $data */

    use Trama\Inherited\Support\Icons\Heroicon;

    use function Trama\Inherited\Support\generate_icon_html;
@endphp
<nav aria-label="{{ $data->label }}" @class(['fi-pagination', 'fi-simple' => $data->items === []])>
@if ($data->previous !== null)
<button type="button" rel="prev" {{ $data->previous->writeClickAttribute() }} class="fi-btn fi-size-md fi-pagination-previous-btn">{{ $data->previousLabel }}</button>
@endif
@if ($data->sizes !== null)
{{-- How many, then which ones: the size of a page the person chose, before the line that says what is shown. --}}
<div class="trama-pagination-summary"><label class="trama-pagination-size"><span class="trama-pagination-size-label">{{ $data->sizesLabel }}</span><span class="fi-input-wrp"><select id="{{ $data->sizes->id }}" class="fi-select-input" wire:change="{{ $data->sizes->method }}($event.target.value)">@foreach ($data->sizes->sizes as $size)<option value="{{ $size }}" @selected($size === $data->sizes->current)>{{ $size }}</option>@endforeach</select></span></label>@if ($data->overview !== null)<span class="fi-pagination-overview">{{ $data->overview }}</span>@endif</div>
@elseif ($data->overview !== null)
<span class="fi-pagination-overview">{{ $data->overview }}</span>
@endif
@if ($data->next !== null)
<button type="button" rel="next" {{ $data->next->writeClickAttribute() }} class="fi-btn fi-size-md fi-pagination-next-btn">{{ $data->nextLabel }}</button>
@endif
@if ($data->items !== [])
<ol class="fi-pagination-items">
@if ($data->previous !== null)
<li class="fi-pagination-item"><button type="button" rel="prev" aria-label="{{ $data->previousLabel }}" {{ $data->previous->writeClickAttribute() }} class="fi-pagination-item-btn">{{ generate_icon_html(Heroicon::ChevronLeft) }}</button></li>
@endif
@foreach ($data->items as $item)
<li @class(['fi-pagination-item', 'fi-active' => $item->current, 'fi-disabled' => $item->goTo === null])><button type="button" {{ $item->writeButtonAttributes() }} class="fi-pagination-item-btn"><span class="fi-pagination-item-label">{{ $item->label }}</span></button></li>
@endforeach
@if ($data->next !== null)
<li class="fi-pagination-item"><button type="button" rel="next" aria-label="{{ $data->nextLabel }}" {{ $data->next->writeClickAttribute() }} class="fi-pagination-item-btn">{{ generate_icon_html(Heroicon::ChevronRight) }}</button></li>
@endif
</ol>
@endif
</nav>
