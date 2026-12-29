@props([
    'status' => 'pending',
    'label' => null,
])

@php
    $normalized = strtolower(trim((string) $status));
    $variant = match ($normalized) {
        'active', 'completed', 'approved', 'on_track', 'on track', 'online', 'ready' => 'success',
        'in_progress', 'in progress', 'review', 'in_review', 'planning', 'open' => 'info',
        'pending', 'at_risk', 'at risk', 'on_hold', 'on hold', 'draft', 'due_soon' => 'warning',
        'overdue', 'delayed', 'blocked', 'locked', 'rejected', 'inactive', 'failed' => 'danger',
        default => 'neutral',
    };
    $display = $label ?? ucwords(str_replace(['_', '-'], ' ', $normalized));
@endphp

<span {{ $attributes->merge(['class' => "bel-badge bel-badge-{$variant}"]) }}>
    {{ $display }}
</span>
