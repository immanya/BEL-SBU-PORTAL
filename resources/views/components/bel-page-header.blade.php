@props([
    'title',
    'subtitle' => null,
    'breadcrumbs' => [],
])

<div {{ $attributes->merge(['class' => 'bel-page-header']) }}>
    <div>
        @if (! empty($breadcrumbs))
            <nav aria-label="Breadcrumb">
                <ol class="bel-breadcrumb">
                    @foreach ($breadcrumbs as $crumb)
                        <li class="d-inline-flex align-items-center gap-1">
                            @if (! $loop->last && ! empty($crumb['url']))
                                <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                                <i class="bi bi-chevron-right" style="font-size: 0.65rem;" aria-hidden="true"></i>
                            @else
                                <span aria-current="page">{{ $crumb['label'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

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
