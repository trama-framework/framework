{{--
    The filters of a table, laid out as Filament lays out the filters above the content of a table
    (inherited/README.md): a grid of one column, then 2, 3, 4 and 5 as the table is wider (from 24, 42, 56 and 72rem
    of the table: a cell stays at least 12rem), each filter one cell, and under the grid its buttons. The same for the
    table and for its skeleton.

    $slot     the fields, one a cell
    $actions  optional: the buttons under the grid
--}}
<div class="fi-ta-filters">
    <div class="fi-grid @sm:fi-grid-cols @2xl:fi-grid-cols @4xl:fi-grid-cols @6xl:fi-grid-cols trama-ta-filters-fields" style="--cols-default: repeat(1, minmax(0, 1fr)); --cols-csm: repeat(2, minmax(0, 1fr)); --cols-c2xl: repeat(3, minmax(0, 1fr)); --cols-c4xl: repeat(4, minmax(0, 1fr)); --cols-c6xl: repeat(5, minmax(0, 1fr))">
        {{ $slot }}
    </div>

    @isset($actions)
        <div class="fi-ta-filters-actions-ctn trama-ta-filters-buttons">{{ $actions }}</div>
    @endisset
</div>
