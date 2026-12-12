{{--
    A header of a column, for the table and for its skeleton. Written with no indentation, as the rows are: the spaces
    around each header went with every update of the table.

    $label     the label of the column
    $classes   the classes of the column: its alignment
    $sorted    the order the list is in by this column, or null
    $sortable  whether the column can be sorted: it shows the arrow
    $sort      what sorting by it asks of the server, or null: in a skeleton, which nothing can click, the arrow alone
--}}
@php
    use Trama\Data\SortDirection;
    use Trama\Inherited\Support\Icons\Heroicon;

    use function Trama\Inherited\Support\generate_icon_html;
@endphp
<th scope="col"@if ($sort !== null) aria-sort="{{ match ($sorted) {
    SortDirection::Ascending => 'ascending',
    SortDirection::Descending => 'descending',
    null => 'none',
} }}"@endif @class(['fi-ta-header-cell', 'fi-ta-header-cell-sorted' => $sorted !== null, $classes => $classes !== ''])>
@if (! $sortable)
{{ $label }}
@elseif ($sort === null)
<span class="fi-ta-header-cell-sort-btn">{{ $label }} {{ generate_icon_html($sorted === SortDirection::Ascending ? Heroicon::ChevronUp : Heroicon::ChevronDown) }}</span>
@else
<button type="button" {{ $sort->writeClickAttribute() }} class="fi-ta-header-cell-sort-btn">{{ $label }} {{ generate_icon_html($sorted === SortDirection::Ascending ? Heroicon::ChevronUp : Heroicon::ChevronDown) }}</button>
@endif
</th>
