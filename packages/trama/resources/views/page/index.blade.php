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
                    @foreach ($data->blocks as $block)
                        @livewire($block->component, $block->parameters, key($block->key))
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-trama::panel.shell>
