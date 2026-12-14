{{--
    Columns and the items in their cells, as a grid of CSS: the columns from each screen up, and the span and the
    start of each item from each screen up (stacked, in the same order, under the narrowest). It draws a grid, and the
    body of a section, which is one.

    $grid  GridViewData
--}}
<div class="{{ $grid->classes }}"@if ($grid->style !== '') style="{{ $grid->style }}"@endif>
    @foreach ($grid->items as $item)
        <div class="{{ $item->classes }}"@if ($item->style !== '') style="{{ $item->style }}"@endif>
            @include('trama::page.blocks', ['blocks' => [$item->content]])
        </div>
    @endforeach
</div>
