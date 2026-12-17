{{--
    A block of actions: its buttons, side by side, and the modal of the action being asked. While its record loads, a
    row of the height of its buttons, with nothing to press.

    $buttons  the buttons, drawn, or null for none
    $modal    the modal of the action being asked, or null
    $loading  for a skeleton, what a screen reader hears; null for the block itself
--}}
<div @class(['trama-actions-block', 'trama-skeleton' => $loading !== null]) @if ($loading !== null) aria-busy="true" @endif>
    @if ($loading !== null)
        <x-trama::loading :loading="$loading" />
        <div class="trama-actions"><span class="trama-action-placeholder"></span><span class="trama-action-placeholder"></span></div>
    @else
        {{ $buttons }}
        {{ $modal }}
    @endif
</div>
