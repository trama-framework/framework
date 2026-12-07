{{--
    One request in the debug panel: its facts and its parts, and under it the
    requests that led to it, the newest first. The entry folds, and so does
    each part of it. It is born folded, unless it has a problem.

    $entry  Trama\Screen\Debug\DebugEntryViewData
--}}
@php /** @var \Trama\Screen\Debug\DebugEntryViewData $entry */ @endphp

<details class="trama-debug-entry" @if ($entry->open) open @endif>
    <summary class="trama-debug-entry-title">
        <span>{{ $entry->title }}</span>
        @if ($entry->problemIcon !== null)
            <span class="trama-debug-problem" role="img" aria-label="{{ $entry->problem }}" title="{{ $entry->problem }}">{{ $entry->problemIcon }}</span>
        @endif
        <span class="trama-debug-entry-summary">{{ $entry->summary }}</span>
    </summary>

    <details class="trama-debug-section" open>
        <summary class="trama-debug-heading">Request</summary>

        <dl class="trama-debug-facts">
            @foreach ($entry->facts as $label => $value)
                <dt>{{ $label }}</dt>
                <dd>{{ $value }}</dd>
            @endforeach
        </dl>
    </details>

    @foreach ($entry->tables as $table)
        <details class="trama-debug-section" @if ($table->open) open @endif>
            <summary class="trama-debug-heading">{{ $table->title }}</summary>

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

                                {{-- One line each: these cells are written for every call, in the answer of every update. --}}
                                @foreach ($row->folds as $fold)
                                    <td class="trama-debug-folded">@if ($fold->lines === []) {{ $fold->label }} @else <details><summary>{{ $fold->label }}</summary>@foreach ($fold->lines as $line) <div>{{ $line }}</div> @endforeach</details> @endif</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </details>
    @endforeach
</details>

@foreach ($entry->ledHere as $before)
    <div class="trama-debug-led-here">
        @include('trama::debug.entry', ['entry' => $before])
    </div>
@endforeach
