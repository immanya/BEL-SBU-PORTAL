<footer class="bel-corporate-footer mt-auto">
    <div class="container-xl">
        <div class="row g-4">
            <div class="col-lg-4">
                <h6>Ghaziabad Unit</h6>
                <div class="fw-semibold text-white mb-1">{{ config('bel.organisation') }}</div>
                <div class="small" style="line-height: 1.55;">
                    {{ config('bel.unit_address') }}<br>
                    Strategic Business Units Project Management Portal
                </div>
                <div class="small mt-2" style="color: #8CA8C4;">
                    Internal Intranet Application Prototype &bull; Zero External CDNs
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <h6>Portal Sections</h6>
                <ul class="list-unstyled d-flex flex-column gap-1 small mb-0">
                    <li><a href="{{ route('home') }}">&rsaquo; Home &amp; Unit Overview</a></li>
                    <li><a href="{{ route('home') }}#sbus">&rsaquo; Strategic Business Units</a></li>
                    <li><a href="{{ route('home') }}#modules">&rsaquo; Core Modules</a></li>
                    <li><a href="{{ route('home') }}#security">&rsaquo; Security Architecture</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h6>Access &amp; Help</h6>
                <ul class="list-unstyled d-flex flex-column gap-1 small mb-0">
                    <li><a href="{{ route('login') }}">&rsaquo; Employee Sign In</a></li>
                    <li><a href="{{ route('register') }}">&rsaquo; Account Registration</a></li>
                    <li><a href="{{ route('password.request') }}">&rsaquo; Forgot / Reset Password</a></li>
                    <li><a href="{{ route('foundation.health') }}">&rsaquo; System Readiness</a></li>
                </ul>
            </div>
            <div class="col-lg-2">
                <h6>Environment</h6>
                <div class="small d-flex flex-column gap-1">
                    <span><i class="bi bi-shield-check me-1" style="color: var(--bel-cerulean);"></i>5-Role RBAC</span>
                    <span><i class="bi bi-wifi-off me-1" style="color: var(--bel-cerulean);"></i>Offline LAN</span>
                    <span><i class="bi bi-clock-history me-1" style="color: var(--bel-cerulean);"></i>30m Timeout</span>
                    <span><i class="bi bi-journal-check me-1" style="color: var(--bel-cerulean);"></i>Audit Logged</span>
                </div>
            </div>
        </div>
    </div>
</footer>
<div class="bel-footer-bottom">
    <div class="container-xl d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>&copy; {{ date('Y') }} {{ config('bel.organisation') }} &mdash; {{ config('bel.unit') }} (Internal Intranet Prototype; not the official public bel-india.in portal).</span>
        <span>Placeholder vector emblem &bull; No real confidential data</span>
    </div>
</div>
