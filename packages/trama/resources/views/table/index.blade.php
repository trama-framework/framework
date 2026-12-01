{{--
    A table: its header, its rows, and what it shows when it has none.
    Ported from the table of Filament's tables package (inherited/README.md).
--}}
@php
    /** @var \Trama\Screen\Table\TableViewData $data */

    use Trama\Inherited\Support\Enums\IconSize;
    use Trama\Inherited\Support\Icons\Heroicon;
    use Trama\Screen\Table\SortDirection;

    use function Trama\Inherited\Support\generate_icon_html;
@endphp

<div class="fi-ta">
    <div @class(['fi-ta-ctn', 'fi-ta-ctn-with-footer' => $data->rows === []])>
        <div class="fi-ta-main">
            <div class="fi-ta-content-ctn fi-fixed-positioning-context">
                @if ($data->rows !== [])
                    <table class="fi-ta-table">
                        <thead>
                            <tr>
                                @foreach ($data->columns as $column)
                                    <th
                                        scope="col"
                                        @if ($column->sort !== null)
                                            aria-sort="{{ match ($column->sorted) {
                                                SortDirection::Ascending => 'ascending',
                                                SortDirection::Descending => 'descending',
                                                null => 'none',
                                            } }}"
                                        @endif
                                        @class(['fi-ta-header-cell', 'fi-ta-header-cell-sorted' => $column->sorted !== null])
                                    >
                                        @if ($column->sort === null)
                                            {{ $column->label }}
                                        @else
                                            <button
                                                type="button"
                                                {{ $column->sort->writeClickAttribute() }}
                                                class="fi-ta-header-cell-sort-btn"
                                            >
                                                {{ $column->label }}

                                                {{ generate_icon_html($column->sorted === SortDirection::Ascending ? Heroicon::ChevronUp : Heroicon::ChevronDown) }}
                                            </button>
                                        @endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($data->rows as $row)
                                <tr class="fi-ta-row" wire:key="row-{{ $row->key }}">
                                    @foreach ($row->cells as $cell)
                                        <td class="fi-ta-cell">
                                            <div class="fi-ta-col">{{ $cell }}</div>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            @if ($data->rows === [])
                <div class="fi-ta-empty-state" role="status">
                    <div class="fi-ta-empty-state-content">
                        <div class="fi-ta-empty-state-icon-bg">
                            {{ generate_icon_html(Heroicon::OutlinedXMark, size: IconSize::Large) }}
                        </div>

                        <h3 class="fi-ta-empty-state-heading">{{ $data->emptyState->title }}</h3>

                        @if ($data->emptyState->description !== null)
                            <p class="fi-ta-empty-state-description">{{ $data->emptyState->description }}</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
