@props([
    'label',
    'value' => 0,
    'suffix' => '',
    'decimals' => 0,
    'icon' => 'bi-bar-chart',
    'tone' => 'primary', // primary | navy | success | warning | danger | gold
    'meta' => null,
    'animate' => true,
])

@php
    $toneClass = match ($tone) {
        'navy' => 'kpi-navy',
        'success' => 'kpi-success',
        'warning' => 'kpi-warning',
        'danger' => 'kpi-danger',
        'gold' => 'kpi-gold',
        default => '',
    };
@endphp

<div {{ $attributes->merge(['class' => "bel-card bel-card-hover bel-kpi {$toneClass}"]) }}>
    <div class="d-flex align-items-start justify-content-between gap-3">
        <div>
            <div class="bel-kpi-label">{{ $label }}</div>
            <div class="bel-kpi-value bel-tabular"
                 @if ($animate && is_numeric($value))
                     data-bel-counter="{{ $value }}"
                     data-bel-suffix="{{ $suffix }}"
                     data-bel-decimals="{{ $decimals }}"
                 @endif>
                {{ $value }}{{ $suffix }}
            </div>
        </div>
        <span class="bel-kpi-icon" aria-hidden="true">
            <i class="bi {{ $icon }}"></i>
        </span>
    </div>

    @if ($meta)
        <div class="bel-kpi-meta">{!! $meta !!}</div>
    @endif
</div>
