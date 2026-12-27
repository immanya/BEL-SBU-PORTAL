<aside class="bel-sidebar" aria-label="Primary portal navigation">
    <a href="{{ route('dashboard') }}" class="bel-sidebar-brand">
        <img src="{{ asset('images/bel-emblem.svg') }}" alt="BEL Portal Emblem">
        <div class="bel-brand-text lh-sm">
            <div class="bel-brand-title">BEL SBU Portal</div>
            <div class="bel-brand-sub">Ghaziabad Unit</div>
        </div>
    </a>

    <nav class="bel-sidebar-nav">
        <div class="bel-nav-group-label">Workspace</div>
        <a href="{{ route('dashboard') }}" class="bel-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i>
            <span class="bel-nav-label">Dashboard</span>
        </a>
        @auth
            @if (auth()->user()->hasRole('super_admin', 'sbu_admin'))
                <a href="{{ route('organisation.index') }}" class="bel-nav-link {{ request()->routeIs('organisation.*') ? 'active' : '' }}">
                    <i class="bi bi-diagram-3"></i>
                    <span class="bel-nav-label">Organisation</span>
                </a>
            @endif
        @endauth
        <a href="{{ route('projects.index') }}" class="bel-nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}">
            <i class="bi bi-kanban"></i>
            <span class="bel-nav-label">Projects</span>
        </a>
        <a href="{{ route('milestones.index') }}" class="bel-nav-link {{ request()->routeIs('milestones.*') ? 'active' : '' }}">
            <i class="bi bi-flag"></i>
            <span class="bel-nav-label">Milestones</span>
        </a>
        <a href="{{ route('tasks.index') }}" class="bel-nav-link {{ request()->routeIs('tasks.*') ? 'active' : '' }}">
            <i class="bi bi-list-check"></i>
            <span class="bel-nav-label">Tasks</span>
        </a>

        <div class="bel-nav-group-label">Communication</div>
        <a href="{{ route('mail.index') }}" class="bel-nav-link {{ request()->routeIs('mail.*') ? 'active' : '' }}">
            <i class="bi bi-envelope-paper"></i>
            <span class="bel-nav-label">Internal Mail</span>
            <span class="bel-nav-badge" id="topbarMailBadge" style="display:none;">0</span>
        </a>
        <a href="{{ route('notifications.index') }}" class="bel-nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
            <i class="bi bi-bell"></i>
            <span class="bel-nav-label">Notifications</span>
            <span class="bel-nav-badge bg-danger" id="topbarNotifBadge" style="display:none;">0</span>
        </a>

        <div class="bel-nav-group-label">Governance</div>
        <a href="{{ route('reports.index') }}" class="bel-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            <i class="bi bi-bar-chart-line"></i>
            <span class="bel-nav-label">Reports &amp; CSV</span>
        </a>
        @auth
            @if (auth()->user()->hasRole('super_admin', 'sbu_admin'))
                <a href="{{ route('audit-logs.page') }}" class="bel-nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-lock"></i>
                    <span class="bel-nav-label">Audit Logs</span>
                </a>
            @endif
            @if (auth()->user()->hasRole('super_admin'))
                <a href="{{ route('settings.page') }}" class="bel-nav-link {{ request()->routeIs('settings.page') ? 'active' : '' }}">
                    <i class="bi bi-sliders"></i>
                    <span class="bel-nav-label">Security Settings</span>
                </a>
                <a href="{{ route('settings.permissions') }}" class="bel-nav-link {{ request()->routeIs('settings.permissions') ? 'active' : '' }}">
                    <i class="bi bi-ui-checks"></i>
                    <span class="bel-nav-label">Permissions &amp; Controls</span>
                </a>
            @endif
        @endauth

        <div class="bel-nav-group-label">Reference</div>
        <a href="{{ route('foundation.design-system') }}" class="bel-nav-link {{ request()->routeIs('foundation.design-system') ? 'active' : '' }}">
            <i class="bi bi-palette2"></i>
            <span class="bel-nav-label">Design System</span>
        </a>
        <a href="{{ route('home') }}" class="bel-nav-link">
            <i class="bi bi-globe2"></i>
            <span class="bel-nav-label">Landing Page</span>
        </a>
    </nav>

    <div class="bel-sidebar-footer">
        <span class="bel-offline-pill">
            <i class="bi bi-check-circle-fill"></i>
            <span class="bel-sidebar-footer-text">LAN / Offline Mode</span>
        </span>
    </div>
</aside>
