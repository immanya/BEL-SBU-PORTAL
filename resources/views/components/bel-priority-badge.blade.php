@props([
    'priority' => 'medium',
])

@php
    $normalized = strtolower(trim((string) $priority));
    [$variant, $icon] = match ($normalized) {
        'critical', 'urgent' => ['danger', 'bi-exclamation-octagon-fill'],
        'high' => ['warning', 'bi-arrow-up-circle-fill'],
        'low' => ['neutral', 'bi-arrow-down-circle'],
        default => ['info', 'bi-dash-circle-fill'],
    };
@endphp

<span {{ $attributes->merge(['class' => "bel-badge bel-badge-no-dot bel-badge-{$variant}"]) }}>
    <i class="bi {{ $icon }}" aria-hidden="true"></i>
    {{ ucfirst($normalized) }}
</span>
