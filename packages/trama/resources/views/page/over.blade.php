{{--
    A page opened over another: a dialog of HTML, opened as a modal, so the page under it is out of reach and the focus
    stays inside; a modal in the middle, or a panel that slides in from the end side. Its head has the title of the page,
    a link to the page itself and a button that closes it; Escape closes it too, and the focus goes back to what opened
    it. Its blocks are the blocks of the page, each loading apart.

    $title      the title of the page
    $slideOver  whether it slides in from the side
    $address    the address of the page itself
    $blocks     the blocks, as the view of the blocks of a page receives them
--}}
<dialog
    @class(['trama-dialog', 'trama-over', 'trama-over-slide' => $slideOver, 'trama-over-modal' => ! $slideOver])
    wire:ignore.self
    x-data="tramaDialog"
    x-on:cancel.prevent="Livewire.dispatch('trama-close-over')"
    aria-labelledby="trama-over-heading"
>
    <div class="trama-dialog-window trama-over-window">
        <header class="trama-over-header">
            <h2 id="trama-over-heading" class="trama-dialog-heading">{{ $title }}</h2>

            <a class="trama-over-page-link" href="{{ $address }}">{{ __('trama::action.over.open_as_page') }}</a>

            <button type="button" class="trama-over-close" x-on:click="Livewire.dispatch('trama-close-over')" aria-label="{{ __('trama::action.over.close') }}"></button>
        </header>

        <div class="trama-over-content">
            @include('trama::page.blocks', ['blocks' => $blocks])
        </div>
    </div>
</dialog>
