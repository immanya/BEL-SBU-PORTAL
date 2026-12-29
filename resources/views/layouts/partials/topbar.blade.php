<header class="bel-topbar">
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-bel-outline btn-sm" data-bel-sidebar-toggle aria-label="Toggle navigation">
            <i class="bi bi-list"></i>
        </button>
        <div class="d-none d-sm-block lh-sm">
            <span class="fw-semibold" style="color: var(--bel-navy-900); font-size: 13.5px;">{{ config('bel.organisation') }}</span>
            <span class="mx-1 bel-text-muted">|</span>
            <span class="small bel-text-cerulean fw-semibold">{{ config('bel.unit') }}</span>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        @if (config('bel.demo_mode'))
            <span class="bel-badge bel-badge-warning d-none d-md-inline-flex"><i class="bi bi-info-circle"></i> Demo Data Mode</span>
        @endif

        @auth
            <div class="dropdown">
                <button class="btn btn-bel-outline btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-badge text-primary"></i>
                    <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
                    <span class="bel-badge bel-badge-info">{{ auth()->user()->role?->name }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-semibold small">{{ auth()->user()->name }}</div>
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
            <a href="{{ route('login') }}" class="btn btn-bel-primary btn-sm">Sign In</a>
        @endauth
    </div>
</header>
