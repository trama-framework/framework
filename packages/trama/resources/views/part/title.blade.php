{{--
    The head of a component with its title, and, when written, the icon before it and its description under it. A
    section and a table draw their heads with it.

    $title  \Trama\Screen\Part\TitleViewData
    $tag    the element of the head: header for a section, div for a table
    $class  the class of the head, the one of the component: fi-section-header or fi-ta-header
--}}
<{{ $tag }} class="{{ $class }}">
    @if ($title->icon === '' && $title->description === null)
        <h2 class="{{ $class }}-heading{{ $title->classes === '' ? '' : ' '.$title->classes }}">{{ $title->text }}</h2>
    @else
        <div class="trama-title">
            {!! $title->icon !!}
            <div class="trama-title-text">
                <h2 class="{{ $class }}-heading{{ $title->classes === '' ? '' : ' '.$title->classes }}">{{ $title->text }}</h2>
                @if ($title->description !== null)
                    <p class="trama-title-description">{{ $title->description }}</p>
                @endif
            </div>
        </div>
    @endif
</{{ $tag }}>
