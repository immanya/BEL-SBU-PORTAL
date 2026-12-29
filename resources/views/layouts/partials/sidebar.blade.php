<aside class="bel-sidebar" aria-label="Primary portal navigation">
    <a href="{{ route('dashboard') }}" class="bel-sidebar-brand">
        <img src="{{ asset('images/bel-emblem.svg') }}" alt="BEL Portal Emblem">
        <div class="bel-brand-text">
            <div class="bel-brand-title">BEL SBU Portal</div>
            <div class="bel-brand-sub">Ghaziabad Unit</div>
        </div>
    </a>

    <nav class="bel-sidebar-nav">
        <div class="bel-nav-group-label">Core Workspace</div>
        <a href="{{ route('dashboard') }}" class="bel-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i><span class="bel-nav-label">Dashboard</span>
        </a>
        @auth
            @if (auth()->user()->hasRole('super_admin', 'sbu_admin'))
                <a href="{{ route('organisation.index') }}" class="bel-nav-link {{ request()->routeIs('organisation.*') ? 'active' : '' }}">
                    <i class="bi bi-diagram-3"></i><span class="bel-nav-label">Organisation</span>
                </a>
            @endif
        @endauth
        <a href="{{ route('projects.index') }}" class="bel-nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}">
            <i class="bi bi-folder2-open"></i><span class="bel-nav-label">Projects</span>
        </a>
        <a href="{{ route('milestones.index') }}" class="bel-nav-link {{ request()->routeIs('milestones.*') ? 'active' : '' }}">
            <i class="bi bi-flag"></i><span class="bel-nav-label">Milestones</span>
        </a>
        <a href="{{ route('tasks.index') }}" class="bel-nav-link {{ request()->routeIs('tasks.*') ? 'active' : '' }}">
            <i class="bi bi-check2-square"></i><span class="bel-nav-label">Tasks &amp; Timer</span>
        </a>

        <div class="bel-nav-group-label">Communication</div>
        <a href="{{ route('mail.index') }}" class="bel-nav-link {{ request()->routeIs('mail.*') ? 'active' : '' }}">
            <i class="bi bi-envelope"></i><span class="bel-nav-label">Internal Mail</span>
            <span class="bel-nav-badge" id="topbarMailBadge" style="display:none;">0</span>
        </a>
        <a href="{{ route('notifications.index') }}" class="bel-nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
            <i class="bi bi-bell"></i><span class="bel-nav-label">Notifications</span>
            <span class="bel-nav-badge bg-danger text-white" id="topbarNotifBadge" style="display:none;">0</span>
        </a>

        <div class="bel-nav-group-label">Governance</div>
        <a href="{{ route('reports.index') }}" class="bel-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-spreadsheet"></i><span class="bel-nav-label">Reports &amp; CSV</span>
        </a>
        @auth
            @if (auth()->user()->hasRole('super_admin', 'sbu_admin'))
                <a href="{{ route('audit-logs.page') }}" class="bel-nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i><span class="bel-nav-label">Audit Logs</span>
                </a>
            @endif
            @if (auth()->user()->hasRole('super_admin'))
                <a href="{{ route('settings.page') }}" class="bel-nav-link {{ request()->routeIs('settings.page') ? 'active' : '' }}">
                    <i class="bi bi-sliders"></i><span class="bel-nav-label">Security Settings</span>
                </a>
                <a href="{{ route('settings.permissions') }}" class="bel-nav-link {{ request()->routeIs('settings.permissions') ? 'active' : '' }}">
                    <i class="bi bi-shield-check"></i><span class="bel-nav-label">Permissions &amp; Access</span>
                </a>
            @endif
        @endauth

        <div class="bel-nav-group-label">Account</div>
        <a href="{{ route('profile.show') }}" class="bel-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
            <i class="bi bi-person-circle"></i><span class="bel-nav-label">My Profile</span>
        </a>
        <a href="{{ route('home') }}" class="bel-nav-link">
            <i class="bi bi-globe2"></i><span class="bel-nav-label">Portal Home</span>
        </a>
    </nav>

    <div class="bel-sidebar-footer">
        <span class="bel-offline-pill">
            <i class="bi bi-check-circle-fill"></i>
            <span class="bel-sidebar-footer-text">Offline Intranet</span>
        </span>
    </div>
</aside>
