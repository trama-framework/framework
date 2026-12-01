{{--
    What a panel shows at its own address while it has no pages.

    $data  Trama\Screen\Panel\PanelShellData
--}}
@php
    use Trama\Inherited\Support\Icons\Heroicon;
@endphp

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
                    <x-trama-inherited::empty-state
                        :heading="__('trama::layout.empty.heading')"
                        :description="__('trama::layout.empty.description')"
                        :icon="Heroicon::OutlinedSquares2x2"
                    />
                </div>
            </div>
        </div>
    </div>
</x-trama::panel.shell>
