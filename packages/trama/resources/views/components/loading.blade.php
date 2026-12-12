{{--
    What a screen reader hears while a block loads, in a skeleton: the skeleton itself is aria-busy, and hidden from it.

    $loading  what it hears
--}}
@props(['loading'])
<span class="fi-sr-only" role="status">{{ $loading }}</span>
