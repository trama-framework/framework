{{--
    A table: its header, its rows, and what it shows when it has none.
    Ported from the table of Filament's tables package (inherited/README.md).
--}}
@php
    /** @var \Trama\Screen\Table\TableViewData $data */

    use Trama\Inherited\Support\Icons\Heroicon;
    use Trama\Data\SortDirection;

    use function Trama\Inherited\Support\generate_icon_html;
@endphp

<div class="fi-ta" @if ($data->addressPrefix !== null) data-trama-table-address="{{ $data->addressPrefix }}" @endif>
    <div @class(['fi-ta-ctn', 'fi-ta-ctn-with-footer' => $data->rows === [] || $data->pagination !== null])>
        <div class="fi-ta-main">
            @if ($data->filters !== null)
                {{--
                    The filters: a row above the table, always in sight. The fields are bound to the page, so nothing is
                    asked of the server while one changes: "Apply" sends them all at once, and so does Enter in a text.
                --}}
                <div
                    x-data="tramaTableFilters({ key: @js($data->filters->key), values: @js((object) $data->filters->values), method: @js($data->filters->applyMethod), before: @js($data->filters->applyArguments) })"
                    x-on:trama-table-filters.window="shown($event)"
                    x-on:keydown.enter="applyOnEnter($event)"
                    class="trama-ta-filters"
                >
                    <div class="trama-ta-filters-fields">
                        @foreach ($data->filters->fields as $field)
                            {{ $field }}
                        @endforeach
                    </div>

                    <div class="trama-ta-filters-buttons">
                        <x-trama-inherited::button type="button" x-on:click="apply()" color="primary" class="trama-ta-filters-apply">{{ $data->filters->applyLabel }}</x-trama-inherited::button>

                        @if ($data->filters->clear !== null)
                            <button type="button" {{ $data->filters->clear->writeClickAttribute() }} class="fi-btn fi-size-md trama-ta-filters-clear">{{ $data->filters->clearLabel }}</button>
                        @endif
                    </div>
                </div>
            @endif

            <div class="fi-ta-content-ctn fi-fixed-positioning-context">
                @if ($data->rows !== [])
                    <table class="fi-ta-table">
                        <thead>
                            <tr>
                                {{-- Written with little indentation, as the rows are: the spaces around each header went with every update of the table. --}}
@foreach ($data->columns as $column)
<th scope="col" @if ($column->sort !== null) aria-sort="{{ match ($column->sorted) {
    SortDirection::Ascending => 'ascending',
    SortDirection::Descending => 'descending',
    null => 'none',
} }}" @endif @class(['fi-ta-header-cell', 'fi-ta-header-cell-sorted' => $column->sorted !== null])>
@if ($column->sort === null)
{{ $column->label }}
@else
<button type="button" {{ $column->sort->writeClickAttribute() }} class="fi-ta-header-cell-sort-btn">{{ $column->label }} {{ generate_icon_html($column->sorted === SortDirection::Ascending ? Heroicon::ChevronUp : Heroicon::ChevronDown) }}</button>
@endif
</th>
@endforeach
                            </tr>
                        </thead>

                        <tbody>
                            {{-- Written without indentation: this is repeated for every cell, and the spaces were most of what a table weighed. --}}
@foreach ($data->rows as $row)
<tr class="fi-ta-row" wire:key="row-{{ $row->key }}">@foreach ($row->cells as $cell)<td class="fi-ta-cell"><div class="fi-ta-col">{{ $cell }}</div></td>@endforeach</tr>
@endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            @if ($data->rows === [])
                <div class="fi-ta-empty-state" role="status">
                    <div class="fi-ta-empty-state-content">
                        @if ($data->emptyState->icon !== null)
                            <div class="fi-ta-empty-state-icon-bg">{{ $data->emptyState->icon }}</div>
                        @endif

                        <h3 class="fi-ta-empty-state-heading">{{ $data->emptyState->title }}</h3>

                        @if ($data->emptyState->description !== null)
                            <p class="fi-ta-empty-state-description">{{ $data->emptyState->description }}</p>
                        @endif

                        @if ($data->emptyState->clear !== null)
                            <button type="button" {{ $data->emptyState->clear->writeClickAttribute() }} class="fi-btn fi-size-md trama-ta-no-results-clear">{{ $data->emptyState->clearLabel }}</button>
                        @endif
                    </div>
                </div>
            @endif

            @if ($data->pagination !== null)
                @include('trama::table.pagination', ['data' => $data->pagination])
            @endif
        </div>
    </div>
</div>
