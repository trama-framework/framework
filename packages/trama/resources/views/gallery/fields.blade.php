{{--
    The fields of the gallery, each in one state.

    $sections  array<string, array<string, Illuminate\Contracts\View\View>>  by title, the drawn field of each case by its description
    $formData  array<string, mixed>                                          the values as the server has them
--}}
<div class="trama-gallery">
    @foreach ($sections as $title => $cases)
        <x-trama-inherited::section :heading="$title" wire:key="section-{{ $loop->index }}">
            <div class="trama-gallery-cases">
                @foreach ($cases as $description => $field)
                    <div class="trama-gallery-case" wire:key="case-{{ $loop->parent->index }}-{{ $loop->index }}">
                        <p class="trama-gallery-description">{{ $description }}</p>
                        {{ $field }}
                    </div>
                @endforeach
            </div>
        </x-trama-inherited::section>
    @endforeach

    <x-trama-inherited::section heading="What the server has">
        <pre class="trama-gallery-values" data-gallery-values>{{ json_encode($formData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>

        <x-trama-inherited::button wire:click="$refresh" color="primary">
            Send the values to the server
        </x-trama-inherited::button>
    </x-trama-inherited::section>
</div>
