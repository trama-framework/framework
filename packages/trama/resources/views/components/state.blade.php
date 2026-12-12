{{--
    The frame of a state of a block: empty, failed, refused. It is the empty state inherited from Filament
    (inherited/README.md), in the place of a block or inside the frame of a table, each with the classes of its place:
    an icon, a title, a description, and, in the slot, what can be done. The title is a heading of the level of its
    place: h2 for a block, which stands among the blocks of a page under its title; h3 inside a table, under the h2 of
    the head of the table.

    $classes      the classes of the frame: fi-empty-state for a block, fi-ta-empty-state for a table
    $heading      h2 for a block, h3 inside a table
    $icon         the icon drawn, or null
    $title        the title, escaped here, or HTML already drawn
    $titleClasses the classes of the text of the title
    $description  the description, escaped here, or HTML already drawn; null for none
    $grouped      whether the title and the description stand in a box of their own, as in the frame of a block
--}}
@props(['classes', 'heading' => 'h2', 'icon' => null, 'title', 'titleClasses' => '', 'description' => null, 'grouped' => true])

<div class="{{ $classes }}-content">
    @if ($icon !== null)
        <div class="{{ $classes }}-icon-bg">
            {{ $icon }}
        </div>
    @endif

    @if ($grouped)
        <div class="{{ $classes }}-text-ctn">
            <{{ $heading }} class="{{ $classes }}-heading{{ $titleClasses === '' ? '' : ' '.$titleClasses }}">{{ $title }}</{{ $heading }}>

            @if ($description !== null)
                <p class="{{ $classes }}-description">{{ $description }}</p>
            @endif
        </div>
    @else
        <{{ $heading }} class="{{ $classes }}-heading{{ $titleClasses === '' ? '' : ' '.$titleClasses }}">{{ $title }}</{{ $heading }}>

        @if ($description !== null)
            <p class="{{ $classes }}-description">{{ $description }}</p>
        @endif
    @endif

    {{ $slot }}
</div>
