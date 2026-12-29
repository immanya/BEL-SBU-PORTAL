@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'hover' => false,
    'flush' => false,
])

<div {{ $attributes->merge(['class' => 'bel-card' . ($hover ? ' bel-card-hover' : '')]) }}>
    @if ($title || isset($actions))
        <div class="bel-card-header">
            <div>
                @if ($title)
                    <h2 class="bel-card-title">
                        @if ($icon)
                            <i class="bi {{ $icon }} text-primary" aria-hidden="true"></i>
                        @endif
                        {{ $title }}
                    </h2>
                @endif
                @if ($subtitle)
                    <p class="bel-card-subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="d-flex align-items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div class="{{ $flush ? '' : 'bel-card-body' }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="bel-card-footer">
            {{ $footer }}
        </div>
    @endisset
</div>
