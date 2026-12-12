{{--
    The blocks of a page, in the order written, and the organisers that place them: a grid, its columns and the span
    and start of each item from each screen up (stacked, in the same order, under the narrowest), each item
    the height of the tallest of its row when it stretches, and a section, a box with a head when it has a title, whose blocks may fill it from edge to
    edge (flush), and which places what it holds at the top, in the middle or at the bottom of its height.
    A row holds its items side by side and a stack one under the other, with no box; a row written from a screen is a
    stack under it. Their items are blocks, pieces, grids and other rows and stacks.
    An organiser holds blocks and other organisers, drawn here again. The gallery hands blocks it drew itself.

    $blocks  list<BlockViewData|GridViewData|SectionViewData|ContainerViewData|Htmlable>
--}}
@php
    use Illuminate\Contracts\Support\Htmlable;
    use Trama\Screen\Page\GridViewData;
    use Trama\Screen\Page\SectionViewData;
    use Trama\Screen\Page\ContainerViewData;
@endphp

@foreach ($blocks as $block)
    @if ($block instanceof GridViewData)
        {{-- The grid in a box of its own: its columns and the spans of its items follow the screen. --}}
        <div class="trama-grid-box">
            <div class="{{ $block->classes }}" style="{{ $block->style }}">
                @foreach ($block->items as $item)
                    <div class="{{ $item->classes }}" style="{{ $item->style }}">
                        @include('trama::page.blocks', ['blocks' => [$item->content]])
                    </div>
                @endforeach
            </div>
        </div>
    @elseif ($block instanceof ContainerViewData)
        <div class="{{ $block->classes }}">
            @include('trama::page.blocks', ['blocks' => $block->items])
        </div>
    @elseif ($block instanceof SectionViewData)
        <section @class(['fi-section', 'fi-section-has-header' => $block->title !== null, 'trama-section', 'trama-section-flush' => $block->flush, $block->verticalAlignment => $block->verticalAlignment !== ''])>
            @if ($block->title !== null)
                @include('trama::part.title', ['title' => $block->title, 'tag' => 'header', 'class' => 'fi-section-header'])
            @endif

            <div class="fi-section-content-ctn">
                <div class="fi-section-content trama-section-content{{ $block->gap === '' ? '' : ' '.$block->gap }}">
                    @include('trama::page.blocks', ['blocks' => $block->blocks])
                </div>
            </div>
        </section>
    @elseif ($block instanceof Htmlable)
        {{ $block }}
    @else
        @livewire($block->component, $block->parameters, key($block->key))
    @endif
@endforeach
