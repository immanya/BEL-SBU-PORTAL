@props([
    'title',
    'subtitle' => null,
    'breadcrumbs' => [],
])

<div {{ $attributes->merge(['class' => 'bel-page-header']) }}>
    <div>
        <h1 class="bel-page-title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="bel-page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="d-flex flex-wrap align-items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
