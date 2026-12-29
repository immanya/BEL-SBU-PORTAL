@props([
    'icon' => 'bi-inbox',
    'title' => 'No records found',
    'description' => 'There are no items to display here yet.',
])

<div {{ $attributes->merge(['class' => 'bel-empty']) }}>
    <div class="bel-empty-icon" aria-hidden="true">
        <i class="bi {{ $icon }}"></i>
    </div>
    <h3 class="h6 fw-bold mb-1">{{ $title }}</h3>
    <p class="small bel-text-muted mb-3 mx-auto" style="max-width: 420px;">{{ $description }}</p>
    @isset($action)
        {{ $action }}
    @endisset
</div>
