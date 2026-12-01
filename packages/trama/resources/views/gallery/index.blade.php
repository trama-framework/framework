{{--
    The gallery of components, inside the shell of the panel.

    $data  Trama\Screen\Panel\PanelShellData
--}}
<x-trama::panel.shell :data="$data">
    <div class="fi-page">
        <div class="fi-page-header-main-ctn">
            <header class="fi-header">
                <div>
                    <h1 class="fi-header-heading">{{ $data->pageTitle }}</h1>
                </div>
            </header>

            <div class="fi-page-main">
                <div class="fi-page-content">
                    <livewire:trama-field-gallery />
                </div>
            </div>
        </div>
    </div>
</x-trama::panel.shell>
