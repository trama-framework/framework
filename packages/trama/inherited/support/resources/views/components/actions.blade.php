@props([
    'actions' => [],
    'alignment' => null,
    'fullWidth' => false,
])

@php
    use Trama\Inherited\Support\Enums\Alignment;
    use Illuminate\Contracts\Support\Htmlable;

    $alignment ??= Alignment::Start;

    if (is_array($actions)) {
        $actions = array_filter(
            $actions,
            fn ($action): bool => $action->isVisible(),
        );
    }

    if (! $alignment instanceof Alignment) {
        $alignment = filled($alignment) ? (Alignment::tryFrom($alignment) ?? $alignment) : null;
    }

    $hasActions = false;

    $hasSlot = ! \Trama\Inherited\Support\is_slot_empty($slot);
    $actionsAreHtmlable = $actions instanceof Htmlable;

    if ($hasSlot) {
        $hasActions = true;
    } elseif ($actionsAreHtmlable) {
        $hasActions = ! \Trama\Inherited\Support\is_slot_empty($actions);
    } else {
        $hasActions = filled($actions);
    }
@endphp

@if ($hasActions)
    <div
        {{
            $attributes->class([
                'fi-ac',
                'fi-width-full' => $fullWidth,
                ($alignment instanceof Alignment) ? "fi-align-{$alignment->value}" : (is_string($alignment) ? $alignment : null) => ! $fullWidth,
            ])
        }}
    >
        @if ($hasSlot)
            {{ $slot }}
        @elseif ($actionsAreHtmlable)
            {{ $actions }}
        @else
            @foreach ($actions as $action)
                {{ $action }}
            @endforeach
        @endif
    </div>
@endif
