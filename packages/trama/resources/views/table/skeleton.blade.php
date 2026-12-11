{{--
    The skeleton of a table that loads apart: the frame, the real header and the labels of the filters, with grey bars
    where the records will be. It has the shape of the table, so nothing moves when the records arrive. Nothing in it
    can be clicked.
--}}
@php
    /** @var \Trama\Screen\Table\TableSkeletonViewData $data */

    use Trama\Inherited\Support\Icons\Heroicon;

    use function Trama\Inherited\Support\generate_icon_html;
@endphp

<div @class(['fi-ta', 'trama-skeleton', 'trama-vertical-align-'.$data->verticalAlignment => $data->verticalAlignment !== 'top']) aria-busy="true">
    <span class="fi-sr-only" role="status">{{ $data->loading }}</span>
    <div @class(['fi-ta-ctn', 'fi-ta-ctn-with-footer' => $data->footer]) aria-hidden="true">
        <div class="fi-ta-main">
            @if ($data->title !== null)
                <div class="fi-ta-header">
                    <h2 class="fi-ta-header-heading">{{ $data->title }}</h2>
                </div>
            @endif
            @if ($data->filters !== [])
                {{-- The filters as the table will draw them: the same container, grid and actions, the labels above or inside. --}}
                <div class="fi-ta-filters-above-content-ctn trama-ta-filters">
                    <div class="fi-ta-filters">
                    <div class="fi-grid @sm:fi-grid-cols @2xl:fi-grid-cols @4xl:fi-grid-cols @6xl:fi-grid-cols trama-ta-filters-fields" style="--cols-default: repeat(1, minmax(0, 1fr)); --cols-csm: repeat(2, minmax(0, 1fr)); --cols-c2xl: repeat(3, minmax(0, 1fr)); --cols-c4xl: repeat(4, minmax(0, 1fr)); --cols-c6xl: repeat(5, minmax(0, 1fr))">
                        @foreach ($data->filters as $label)
                            <div @class(['fi-fo-field', 'trama-label-inside' => $data->labelsInside])>
                                <div @class(['fi-fo-field-label-col', 'fi-sr-only' => $data->labelsInside])><div class="fi-fo-field-label-ctn"><span class="fi-fo-field-label"><span class="fi-fo-field-label-content">{{ $label }}</span></span></div></div>
                                <div class="fi-fo-field-content-col"><div class="fi-input-wrp trama-skeleton-input"></div></div>
                            </div>
                        @endforeach
                    </div>

                    @if ($data->actions)
                        <div class="fi-ta-filters-actions-ctn trama-ta-filters-buttons"><span class="fi-btn fi-size-md trama-skeleton-input trama-skeleton-button"></span></div>
                    @endif
                    </div>
                </div>
            @endif

            <div class="fi-ta-content-ctn">
                <table class="fi-ta-table">
                    <thead>
                        <tr>
@foreach ($data->columns as $column)
<th scope="col" @class(['fi-ta-header-cell', 'fi-ta-header-cell-sorted' => $column['sorted'] !== null])>
@if ($column['sortable'])
<span class="fi-ta-header-cell-sort-btn">{{ $column['label'] }} {{ generate_icon_html($column['sorted'] === \Trama\Data\SortDirection::Ascending ? Heroicon::ChevronUp : Heroicon::ChevronDown) }}</span>
@else
{{ $column['label'] }}
@endif
</th>
@endforeach
                        </tr>
                    </thead>

                    <tbody>
@for ($row = 0; $row < $data->rows; $row++)
<tr class="fi-ta-row">@foreach ($data->columns as $column)<td class="fi-ta-cell"><div class="fi-ta-col"><div class="fi-ta-text fi-ta-text-item fi-size-sm"><span class="trama-skeleton-bar">&nbsp;</span></div></div></td>@endforeach</tr>
@endfor
                    </tbody>
                </table>
            </div>

            @if ($data->footer)
                <div class="fi-pagination fi-simple trama-skeleton-footer"><span class="trama-skeleton-bar">&nbsp;</span></div>
            @endif
        </div>
    </div>
</div>
