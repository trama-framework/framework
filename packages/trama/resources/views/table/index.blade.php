{{--
    A table: its header, its rows, and what it shows when it has none.
    Ported from the table of Filament's tables package (inherited/README.md).
--}}
@php /** @var \Trama\Screen\Table\TableViewData $data */ @endphp

<div @class(['fi-ta', $data->verticalAlignment => $data->verticalAlignment !== '']) @if ($data->addressPrefix !== null) data-trama-table-address="{{ $data->addressPrefix }}" @endif>
    <div @class(['fi-ta-ctn', 'fi-ta-ctn-with-footer' => $data->rows === [] || $data->pagination !== null])>
        <div class="fi-ta-main">
            @if ($data->title !== null)
                @include('trama::part.title', ['title' => $data->title, 'tag' => 'div', 'class' => 'fi-ta-header'])
            @endif
            @if ($data->filters !== null)
                {{--
                    The filters, above the table, always in sight (components/table/filters.blade.php), and under the
                    grid "Apply" then "Clear". The fields are bound to the
                    page, so nothing is asked of the server while one changes: "Apply" sends them all at once, and so
                    does Enter in a text.
                --}}
                <div
                    x-data="tramaTableFilters({ key: @js($data->filters->key), values: @js((object) $data->filters->values), method: @js($data->filters->applyMethod), before: @js($data->filters->applyArguments), onChange: @js($data->filters->applyOnChange), selects: @js($data->filters->selects) })"
                    x-on:trama-table-filters.window="shown($event)"
                    x-on:keydown.enter="applyOnEnter($event)"
                    x-on:focusout="appliedOnLeaving($event)"
                    class="fi-ta-filters-above-content-ctn trama-ta-filters"
                >
                    <x-trama::table.filters>
                        @foreach ($data->filters->fields as $field)
                            {{ $field }}
                        @endforeach

                        @if (! $data->filters->applyOnChange || $data->filters->clear !== null)
                            <x-slot:actions>
                                @unless ($data->filters->applyOnChange)
                                    <x-trama-inherited::button type="button" x-on:click="apply()" color="primary" class="trama-ta-filters-apply">{{ $data->filters->applyLabel }}</x-trama-inherited::button>
                                @endunless

                                @if ($data->filters->clear !== null)
                                    <button type="button" {{ $data->filters->clear->writeClickAttribute() }} class="fi-btn fi-size-md trama-ta-filters-clear">{{ $data->filters->clearLabel }}</button>
                                @endif
                            </x-slot:actions>
                        @endif
                    </x-trama::table.filters>
                </div>
            @endif

            <div class="fi-ta-content-ctn fi-fixed-positioning-context">
                @if ($data->rows !== [])
                    <table class="fi-ta-table">
                        <thead>
                            <tr>
                                {{-- Written with little indentation, as the rows are: the spaces around each header went with every update of the table. --}}
@foreach ($data->columns as $column)
@include('trama::table.th', ['label' => $column->label, 'classes' => $column->classes, 'sorted' => $column->sorted, 'sortable' => $column->sort !== null, 'sort' => $column->sort])
@endforeach
                            </tr>
                        </thead>

                        <tbody>
                            {{-- Written without indentation: this is repeated for every cell, and the spaces were most of what a table weighed.
                                A row that opens a page has a link laid over each of its cells, so the whole row answers the pointer as a
                                link does, a new tab included. The one of its first cell is the link of the row, named by what that cell
                                holds; the others repeat it for the pointer alone. A row that opens nothing has none, and is drawn as ever. --}}
@foreach ($data->rows as $row)
<tr class="fi-ta-row{{ $row->classes }}" wire:key="row-{{ $row->key }}">@foreach ($row->cells as $index => $cell)<td class="fi-ta-cell{{ ($row->alignments[$index] ?? '') === '' ? '' : ' '.$row->alignments[$index] }}"><div class="fi-ta-col"{!! $index === 0 ? $row->label : '' !!}>{{ $cell }}</div>{!! $row->links[$index] ?? '' !!}</td>@endforeach</tr>
@endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            @if ($data->rows === [])
                <div class="fi-ta-empty-state" role="status">
                    <x-trama::state classes="fi-ta-empty-state" heading="h3" :grouped="false" :icon="$data->emptyState->icon" :title="$data->emptyState->title" :title-classes="$data->emptyState->titleClasses" :description="$data->emptyState->description">
                        @if ($data->emptyState->clear !== null)
                            <button type="button" {{ $data->emptyState->clear->writeClickAttribute() }} class="fi-btn fi-size-md trama-ta-no-results-clear">{{ $data->emptyState->clearLabel }}</button>
                        @endif
                    </x-trama::state>
                </div>
            @endif

            @if ($data->pagination !== null)
                @include('trama::table.pagination', ['data' => $data->pagination])
            @endif
        </div>
    </div>

    {{-- The modal of the action of a row being asked. --}}
    {{ $data->modal }}
</div>
