@php
    $authLogo = null;
    foreach (['bel-logo.png', 'bel-logo.svg', 'bel-logo.jpg', 'bel-logo.webp'] as $candidate) {
        $candidatePath = public_path('images/' . $candidate);
        if (is_file($candidatePath)) {
            $authLogo = asset('images/' . $candidate) . '?v=' . filemtime($candidatePath);
            break;
        }
    }
@endphp
@if ($authLogo)
    <a href="{{ route('home') }}" class="d-inline-flex flex-column align-items-start gap-2 text-decoration-none mb-4">
        <img src="{{ $authLogo }}" alt="Bharat Electronics Limited" style="height: 48px; width: auto; max-width: 220px; object-fit: contain; display: block;">
        <div style="font-size: 11px; color: #004B87; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase;">
            {{ $subtitle ?? 'Ghaziabad Unit • SBU Intranet Portal' }}
        </div>
    </a>
@else
    <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-white text-decoration-none mb-4">
        <img src="{{ asset('images/bel-emblem.svg') }}" alt="BEL Portal Emblem" width="40" height="40">
        <div class="lh-sm">
            <div class="fw-bold fs-5">BEL SBU Portal</div>
            <div style="font-size: 11px; color: #004B87; letter-spacing: 0.06em; text-transform: uppercase;">{{ $subtitle ?? 'Ghaziabad Unit • Intranet' }}</div>
        </div>
    </a>
@endif
