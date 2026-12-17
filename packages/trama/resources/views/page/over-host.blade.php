{{--
    Where a page opened over another stands: nothing, or that page.

    $over  what draws the page opened over this one, or null
--}}
<div class="trama-page-over-host">
    @if ($over !== null)
        @livewire($over['component'], $over['parameters'], key($over['key']))
    @endif
</div>
