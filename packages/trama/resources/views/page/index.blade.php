{{--
    A page of a panel: its title and its blocks, inside the shell. Each block
    is a component of its own, and the page holds nothing of what a block shows.
    The frame is ported from the page of Filament's panels package (inherited/README.md).
--}}
@php /** @var \Trama\Screen\Page\PageViewData $data */ @endphp

<x-trama::panel.shell :data="$data->shell" :menu="$data->menu" :footer="$data->footer" :sidebar-footer="$data->sidebarFooter">
    <div class="fi-page">
        <div class="fi-page-header-main-ctn">
            <header class="fi-header">
                <div>
                    <h1 class="fi-header-heading">{{ $data->title }}</h1>
                </div>
            </header>

            <div class="fi-page-main">
                <div class="fi-page-content">
                    @include('trama::page.blocks', ['blocks' => $data->blocks])
                </div>
            </div>
        </div>
    </div>

    @if ($data->panelClass !== '')
        {{-- Where a page opened over this one stands. --}}
        <x-slot:over>
            @livewire(\Trama\Screen\Page\PageOverHost::NAME, ['panelClass' => $data->panelClass], key('page-over'))
        </x-slot:over>
    @endif
</x-trama::panel.shell>
