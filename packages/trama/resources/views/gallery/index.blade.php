{{--
    The gallery of components, inside the shell of the panel: its stories in the
    sidebar, by section, and one story in the page.
--}}
@php /** @var \Trama\Screen\Gallery\GalleryPageData $data */ @endphp

<x-trama::panel.shell :data="$data->shell" :footer="$data->footer">
    <x-slot:navigation>
        @foreach ($data->sections as $title => $links)
            <x-trama::panel.navigation-group :label="$title">
                @foreach ($links as $link)
                    <x-trama::panel.navigation-item :label="$link->title" :url="$link->url" :active="$link->current" />
                @endforeach
            </x-trama::panel.navigation-group>
        @endforeach
    </x-slot:navigation>

    <div class="fi-page">
        <livewire:trama-gallery-story :story="$data->story" :panel-class="$data->panelClass" :key="$data->story" />
    </div>
</x-trama::panel.shell>
