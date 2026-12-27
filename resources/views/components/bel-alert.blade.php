@props([
    'type' => 'info', // info | success | warning | danger
    'dismissible' => false,
    'autodismiss' => null,
])

@php
    $icon = match ($type) {
        'success' => 'bi-check-circle-fill',
        'warning' => 'bi-exclamation-triangle-fill',
        'danger' => 'bi-shield-exclamation',
        default => 'bi-info-circle-fill',
    };
@endphp

<div {{ $attributes->merge(['class' => "bel-alert bel-alert-{$type}" . ($dismissible ? ' alert alert-dismissible fade show' : '')]) }}
     role="alert"
     @if ($autodismiss) data-bel-autodismiss="{{ (int) $autodismiss }}" @endif>
    <i class="bi {{ $icon }} fs-6 mt-1 flex-shrink-0" aria-hidden="true"></i>
    <div class="flex-grow-1">{{ $slot }}</div>
    @if ($dismissible)
        <button type="button" class="btn-close btn-sm position-static p-1" data-bs-dismiss="alert" aria-label="Close"></button>
    @endif
</div>
