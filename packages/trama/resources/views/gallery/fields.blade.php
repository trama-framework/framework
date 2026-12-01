{{--
    The fields of the gallery, each in one state.

    $sections  array<string, array<string, Illuminate\Contracts\View\View>>  by title, the drawn field of each case by its description
    $tables    array<string, Illuminate\Contracts\View\View>                 the drawn tables, by their description
    $formData  array<string, mixed>                                          the values as the server has them
    $sorting   array{by: ?string, descending: bool}                          how the table is sorted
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

    <x-trama-inherited::section heading="Table">
        <div class="trama-gallery-tables">
            @foreach ($tables as $description => $table)
                <div class="trama-gallery-case" wire:key="table-{{ $loop->index }}">
                    <p class="trama-gallery-description">{{ $description }}</p>
                    {{ $table }}
                </div>
            @endforeach
        </div>
    </x-trama-inherited::section>

    <x-trama-inherited::section heading="What the server has">
        <pre class="trama-gallery-values" data-gallery-values>{{ json_encode(['formData' => $formData, 'sorting' => $sorting], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>

        <x-trama-inherited::button wire:click="$refresh" color="primary">
            Send the values to the server
        </x-trama-inherited::button>
    </x-trama-inherited::section>
</div>
