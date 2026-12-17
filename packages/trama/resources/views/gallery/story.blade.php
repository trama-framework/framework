{{--
    One story of the gallery: a component, what it is, and each of its states working.
--}}
@php /** @var \Trama\Screen\Gallery\StoryViewData $data */ @endphp

<div class="trama-gallery-content">
    <header class="fi-header">
        <div>
            <h1 class="fi-header-heading">{{ $data->title }}</h1>
            <p class="fi-header-subheading">{{ $data->description }}</p>
        </div>
    </header>

    <div @class(['trama-gallery-columns', 'trama-gallery-columns-single' => $data->serverState === null, 'trama-gallery-columns-stacked' => $data->wide])>
        <div @class(['trama-gallery-cases', 'trama-gallery-cases-wide' => $data->wide])>
            @foreach ($data->cases as $case)
                <section class="trama-gallery-case" wire:key="case-{{ $loop->index }}">
                    <h2 class="trama-gallery-case-name">{{ $case->name }}</h2>

                    <div class="trama-gallery-case-component" data-trama-in-place @if ($case->waiting) data-trama-waiting @endif>{{ $case->component }}</div>

                    <details class="trama-gallery-code" wire:ignore.self>
                        <summary>Show code</summary>
                        <pre><code>{{ $case->code }}</code></pre>
                    </details>
                </section>
            @endforeach
        </div>

        @if ($data->serverState !== null)
            <aside class="trama-gallery-server">
                <x-trama-inherited::section heading="What the server has">
                    <pre class="trama-gallery-values" data-gallery-values>{{ $data->serverState }}</pre>

                    @unless ($data->wide)
                        <x-trama-inherited::button wire:click="$refresh" color="primary">
                            Send the values to the server
                        </x-trama-inherited::button>
                    @endunless
                </x-trama-inherited::section>
            </aside>
        @endif
    </div>
</div>
