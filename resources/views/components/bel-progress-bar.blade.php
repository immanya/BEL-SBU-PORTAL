@props([
    'value' => 0,
    'label' => null,
    'tone' => 'primary', // primary | success | warning | danger
    'size' => 'md',      // md | lg
    'showPercent' => true,
])

@php
    $clamped = max(0, min(100, (float) $value));
    $barTone = match ($tone) {
        'success' => 'is-success',
        'warning' => 'is-warning',
        'danger' => 'is-danger',
        default => '',
    };
@endphp

<div {{ $attributes->merge(['class' => 'bel-progress-wrap']) }}>
    @if ($label || $showPercent)
        <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="small fw-medium text-secondary">{{ $label }}</span>
            @if ($showPercent)
                <span class="small fw-bold bel-tabular text-dark">{{ number_format($clamped, 0) }}%</span>
            @endif
        </div>
    @endif
    <div class="bel-progress {{ $size === 'lg' ? 'bel-progress-lg' : '' }}"
         role="progressbar"
         aria-valuenow="{{ $clamped }}"
         aria-valuemin="0"
         aria-valuemax="100"
         aria-label="{{ $label ?? 'Progress' }}">
        <div class="bel-progress-bar {{ $barTone }}" data-progress="{{ $clamped }}"></div>
    </div>
</div>
