<header class="bel-topbar">
    <div class="d-flex align-items-center gap-2">
        <button type="button"
                class="bel-icon-btn"
                data-bel-sidebar-toggle
                aria-label="Toggle navigation sidebar">
            <i class="bi bi-list"></i>
        </button>

        <div class="d-none d-sm-flex flex-column lh-sm ms-1">
            <span class="fw-semibold small text-dark">{{ config('bel.organisation') }}</span>
            <span class="bel-text-muted" style="font-size: 0.72rem;">{{ config('bel.unit') }} &bull; Intranet Portal</span>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        <div class="bel-topbar-search d-none d-lg-inline-flex" role="presentation" title="Global search arrives with Modules 6–9">
            <i class="bi bi-search"></i>
            <span>Search projects, tasks...</span>
            <kbd>Ctrl K</kbd>
        </div>

        <span class="d-none d-md-inline-flex bel-badge bel-badge-navy bel-badge-no-dot">
            <i class="bi bi-wifi-off"></i> Offline Ready
        </span>

        {{-- Notifications placeholder (wired to DB notifications in Module 10) --}}
        <button type="button" class="bel-icon-btn" title="Notifications (Module 10)" aria-label="Notifications">
            <i class="bi bi-bell"></i>
            <span class="bel-dot-indicator is-live" aria-hidden="true"></span>
        </button>

        {{-- Internal Mail placeholder (wired in Module 9) --}}
        <button type="button" class="bel-icon-btn" title="Internal Mail (Module 9)" aria-label="Internal Mail">
            <i class="bi bi-envelope"></i>
        </button>

        <div class="vr mx-1 d-none d-sm-block" style="height: 24px; opacity: 0.15;"></div>

        {{-- User menu placeholder (bound to Auth::user() in Module 3) --}}
        <div class="dropdown">
            <button class="btn btn-sm d-flex align-items-center gap-2 border-0 bg-transparent px-1"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">
                <span class="bel-avatar">M1</span>
                <span class="d-none d-md-flex flex-column text-start lh-sm">
                    <span class="fw-semibold small text-dark">Foundation Shell</span>
                    <span class="bel-text-muted" style="font-size: 0.7rem;">Auth in Module 3</span>
                </span>
                <i class="bi bi-chevron-down small bel-text-muted d-none d-md-inline"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                <li class="px-3 py-2 small bel-text-muted border-bottom">
                    Module 1 Preview &mdash; Role context activates in Module 3 &amp; 4.
                </li>
                <li>
                    <a class="dropdown-item py-2 small" href="{{ route('foundation.design-system') }}">
                        <i class="bi bi-palette2 me-2"></i> Design System
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-2 small" href="{{ route('foundation.health') }}">
                        <i class="bi bi-activity me-2"></i> System Health (JSON)
                    </a>
                </li>
            </ul>
        </div>
    </div>
</header>
