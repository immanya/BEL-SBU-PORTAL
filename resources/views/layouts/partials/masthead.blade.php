{{-- BEL SBU Portal (Ghaziabad Unit) — Shared Corporate Masthead & Utility Bar --}}
<div class="bel-utility-strip">
    <div class="container-xl d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span><strong>{{ config('bel.organisation') }}</strong></span>
            <span class="opacity-50">|</span>
            <span>{{ config('bel.psu_label') }} &bull; Ministry of Defence</span>
            <span class="opacity-50 d-none d-md-inline">|</span>
            <a href="#mainContent" class="d-none d-md-inline">Skip to Main Content</a>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="d-none d-sm-inline me-1" style="color: #B8CBE0;">Text Size:</span>
            <button type="button" class="bel-font-btn" data-bel-font-size="sm" aria-label="Decrease text size">A-</button>
            <button type="button" class="bel-font-btn active" data-bel-font-size="md" aria-label="Default text size">A</button>
            <button type="button" class="bel-font-btn" data-bel-font-size="lg" aria-label="Increase text size">A+</button>
            <span class="opacity-50 ms-1">|</span>
            <span><i class="bi bi-wifi-off me-1"></i>Offline Intranet</span>
        </div>
    </div>
</div>

@php
    $customLogo = null;
    foreach (['bel-logo.png', 'bel-logo.svg', 'bel-logo.jpg', 'bel-logo.webp'] as $candidate) {
        $candidatePath = public_path('images/' . $candidate);
        if (is_file($candidatePath)) {
            $customLogo = asset('images/' . $candidate) . '?v=' . filemtime($candidatePath);
            break;
        }
    }
@endphp
<header class="bel-masthead">
    <div class="container-xl d-flex justify-content-between align-items-center flex-wrap gap-2">
        <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="bel-masthead-brand">
            @if ($customLogo)
                <img src="{{ $customLogo }}" alt="Bharat Electronics Limited" style="height: 54px; width: auto; max-width: 240px; object-fit: contain; display: block;">
                <div class="border-start ps-3 py-1 d-none d-sm-block" style="border-color: #CBD5E1 !important;">
                    <div class="fw-bold" style="font-size: 13px; color: #004B87; letter-spacing: 0.04em; line-height: 1.2;">{{ strtoupper(config('bel.unit')) }}</div>
                    <div class="bel-masthead-sub" style="margin-top: 2px;">SBU Project Management Portal</div>
                </div>
            @else
                <img src="{{ asset('images/bel-emblem.svg') }}" alt="BEL Placeholder Emblem" width="46" height="46">
                <div>
                    <div class="bel-masthead-title">BHARAT ELECTRONICS</div>
                    <div class="bel-masthead-sub">{{ config('bel.unit') }} &bull; SBU Project Management Portal</div>
                </div>
            @endif
        </a>

        <div class="d-flex align-items-center gap-3 flex-wrap">
            <div class="bel-masthead-unit d-none d-lg-block">
                <div><strong>{{ config('bel.unit') }}</strong> (Site IV, Sahibabad)</div>
                <div class="small">Ghaziabad – 201010, Uttar Pradesh</div>
            </div>

            @auth
                <div class="dropdown">
                    <button class="btn btn-bel-outline btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-badge text-primary"></i>
                        <span class="fw-semibold">{{ auth()->user()->name }}</span>
                        <span class="bel-badge bel-badge-info">{{ auth()->user()->role?->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold small">{{ auth()->user()->name }}</div>
                            <div class="bel-mono small bel-text-muted">{{ auth()->user()->employee_id }} &bull; {{ auth()->user()->sbu?->name ?? 'All SBUs' }}</div>
                        </li>
                        <li><a class="dropdown-item small py-2" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>My Profile</a></li>
                        <li><a class="dropdown-item small py-2" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-2"></i>Notifications</a></li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item small py-2 text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <div class="d-flex gap-2">
                    <a href="{{ route('register') }}" class="btn btn-bel-outline btn-sm">Register</a>
                    <a href="{{ route('login') }}" class="btn btn-bel-primary btn-sm"><i class="bi bi-box-arrow-in-right me-1"></i>Sign In</a>
                </div>
            @endauth
        </div>
    </div>
</header>
