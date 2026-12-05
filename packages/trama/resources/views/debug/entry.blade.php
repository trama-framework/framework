{{--
    One request in the debug panel: what led to it, its facts and its tables.

    $entry  Trama\Screen\Debug\DebugEntryViewData
    $open   whether it starts open
--}}
@php /** @var \Trama\Screen\Debug\DebugEntryViewData $entry */ @endphp

@foreach ($entry->ledHere as $before)
    <div class="trama-debug-led-here">
        @include('trama::debug.entry', ['entry' => $before, 'open' => true])
    </div>
@endforeach

<details class="trama-debug-entry" @if ($open) open @endif>
    <summary class="trama-debug-entry-title">
        <span>{{ $entry->title }}</span>
        <span class="trama-debug-entry-summary">{{ $entry->summary }}</span>
    </summary>

    <dl class="trama-debug-facts">
        @foreach ($entry->facts as $label => $value)
            <dt>{{ $label }}</dt>
            <dd>{{ $value }}</dd>
        @endforeach
    </dl>

    @foreach ($entry->tables as $table)
        <section class="trama-debug-section">
            <h3 class="trama-debug-heading">{{ $table->title }}</h3>

            @if ($table->rows === [])
                <p class="trama-debug-empty">{{ $table->empty }}</p>
            @else
                <table class="trama-debug-table">
                    <thead>
                        <tr>
                            @foreach ($table->headings as $heading)
                                <th scope="col">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($table->rows as $row)
                            <tr @class(['trama-debug-'.$row->tone => $row->tone !== ''])>
                                @foreach ($row->cells as $cell)
                                    <td>{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @endforeach
</details>
