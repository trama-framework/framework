{{--
    The blocks of a page, in the order written, and the organisers that place them: columns side by side, each with
    its proportion as a grid style (stacked, in the same order, on a narrow screen), and a section, a box with a title,
    whose blocks may fill it from edge to edge (flush).
    An organiser holds blocks and other organisers, drawn here again. The gallery hands blocks it drew itself.

    $blocks  list<BlockViewData|ColumnsViewData|SectionViewData|Htmlable>
--}}
@php
    use Illuminate\Contracts\Support\Htmlable;
    use Trama\Screen\Page\ColumnsViewData;
    use Trama\Screen\Page\SectionViewData;
@endphp

@foreach ($blocks as $block)
    @if ($block instanceof ColumnsViewData)
        <div class="trama-columns" style="--trama-columns: {{ $block->template }}">
            @include('trama::page.blocks', ['blocks' => $block->blocks])
        </div>
    @elseif ($block instanceof SectionViewData)
        <section @class(['fi-section', 'fi-section-has-header', 'trama-section', 'trama-section-flush' => $block->flush])>
            <header class="fi-section-header">
                <h2 class="fi-section-header-heading">{{ $block->title }}</h2>
            </header>

            <div class="fi-section-content-ctn">
                <div class="fi-section-content trama-section-content">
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
