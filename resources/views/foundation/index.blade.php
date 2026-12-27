@extends('layouts.app')

@section('title', 'Design System & Foundation')

@section('content')
    <x-bel-page-header
        title="Module 1: Foundation & Design System"
        subtitle="Corporate design tokens, shared layouts, reusable Blade components, and offline intranet readiness checks."
        :breadcrumbs="[
            ['label' => 'Portal', 'url' => route('home')],
            ['label' => 'Module 1'],
            ['label' => 'Design System'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('foundation.health') }}" class="btn btn-bel-outline">
                <i class="bi bi-activity me-1"></i> Health JSON
            </a>
            <button type="button" class="btn btn-bel-primary" data-bs-toggle="modal" data-bs-target="#m1PreviewModal">
                <i class="bi bi-window-stack me-1"></i> Test Modal
            </button>
        </x-slot:actions>
    </x-bel-page-header>

    {{-- Environment & Offline Readiness Status --}}
    <div class="row g-3 mb-4 bel-stagger">
        <div class="col-12 col-sm-6 col-xl-3">
            <x-bel-kpi-card
                label="Offline Assets Ready"
                :value="count(array_filter($assets))"
                :suffix="' / ' . count($assets)"
                icon="bi-hdd-network"
                :tone="in_array(false, $assets, true) ? 'warning' : 'success'"
                meta="Zero external CDNs required"
            />
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <x-bel-kpi-card
                label="Configured SBUs"
                :value="count(config('bel.default_sbus'))"
                icon="bi-diagram-3"
                tone="navy"
                meta="Last 3 names admin-configurable"
            />
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <x-bel-kpi-card
                label="Session Timeout"
                :value="config('bel.security.session_timeout_minutes')"
                suffix=" min"
                icon="bi-clock-history"
                tone="primary"
                meta="Max {{ config('bel.security.max_failed_login_attempts') }} failed logins"
            />
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <x-bel-kpi-card
                label="Database Status"
                :value="$dbConnected ? 'Online' : 'Check'"
                :animate="false"
                icon="bi-database-check"
                :tone="$dbConnected ? 'success' : 'danger'"
                :meta="'PHP ' . $phpVersion . ' &bull; Laravel ' . $laravelVersion"
            />
        </div>
    </div>

    <div class="row g-4">
        {{-- Colour Palette --}}
        <div class="col-12 col-lg-7">
            <x-bel-card title="BEL Corporate Colour Tokens" subtitle="Defined centrally in public/css/bel-tokens.css" icon="bi-palette2">
                <div class="row g-3">
                    @php
                        $swatches = [
                            ['name' => 'Navy 950', 'var' => '--bel-navy-950', 'hex' => '#051529'],
                            ['name' => 'Navy 900', 'var' => '--bel-navy-900', 'hex' => '#0A2540'],
                            ['name' => 'Blue 600', 'var' => '--bel-blue-600', 'hex' => '#1565C0'],
                            ['name' => 'Blue 500', 'var' => '--bel-blue-500', 'hex' => '#1E78D8'],
                            ['name' => 'Gold Accent', 'var' => '--bel-gold-500', 'hex' => '#C89B3C'],
                            ['name' => 'Surface BG', 'var' => '--bel-bg', 'hex' => '#F1F5FA'],
                        ];
                    @endphp
                    @foreach ($swatches as $swatch)
                        <div class="col-6 col-md-4">
                            <div class="bel-swatch">
                                <div class="bel-swatch-color" style="background: {{ $swatch['hex'] }};"></div>
                                <div class="bel-swatch-meta">
                                    <div class="fw-bold">{{ $swatch['name'] }}</div>
                                    <div class="bel-text-muted bel-mono">{{ $swatch['hex'] }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-bel-card>
        </div>

        {{-- Offline Chart.js Check --}}
        <div class="col-12 col-lg-5">
            <x-bel-card title="Offline Chart.js Verification" subtitle="Rendered strictly from local public/vendor/chartjs" icon="bi-pie-chart">
                <div style="height: 220px; position: relative;">
                    <canvas id="m1OfflineChart"></canvas>
                </div>
            </x-bel-card>
        </div>

        {{-- Badges, Alerts & Progress Bars --}}
        <div class="col-12 col-lg-6">
            <x-bel-card title="Badges, Priorities & Progress" subtitle="Reusable Blade components" icon="bi-ui-checks-grid">
                <div class="mb-3">
                    <div class="bel-form-label">Status Badges</div>
                    <div class="d-flex flex-wrap gap-2">
                        <x-bel-status-badge status="completed" />
                        <x-bel-status-badge status="in_progress" />
                        <x-bel-status-badge status="pending" />
                        <x-bel-status-badge status="overdue" />
                        <x-bel-status-badge status="draft" />
                    </div>
                </div>
                <div class="mb-4">
                    <div class="bel-form-label">Priority Badges</div>
                    <div class="d-flex flex-wrap gap-2">
                        <x-bel-priority-badge priority="critical" />
                        <x-bel-priority-badge priority="high" />
                        <x-bel-priority-badge priority="medium" />
                        <x-bel-priority-badge priority="low" />
                    </div>
                </div>
                <div class="d-flex flex-column gap-3">
                    <x-bel-progress-bar label="Radar Integration (sample)" :value="82" tone="success" />
                    <x-bel-progress-bar label="Antenna Validation (sample)" :value="58" />
                    <x-bel-progress-bar label="Metro Signalling Review (sample)" :value="34" tone="warning" />
                </div>
            </x-bel-card>
        </div>

        {{-- Offline Asset Manifest Table --}}
        <div class="col-12 col-lg-6">
            <x-bel-card title="Offline Asset Verification" subtitle="Checked live on local filesystem" icon="bi-shield-check" :flush="true">
                <x-bel-data-table :headers="['Local Asset Path', 'Status']">
                    @foreach ($assets as $path => $exists)
                        <tr>
                            <td class="bel-mono small">{{ $path }}</td>
                            <td>
                                <x-bel-status-badge :status="$exists ? 'ready' : 'failed'" :label="$exists ? 'Present' : 'Missing'" />
                            </td>
                        </tr>
                    @endforeach
                </x-bel-data-table>
            </x-bel-card>
        </div>
    </div>

    <x-bel-modal id="m1PreviewModal" title="Reusable Corporate Modal Component">
        <p class="small text-secondary mb-3">
            This dialog verifies Bootstrap 5 JS is loaded locally without any internet connection.
        </p>
        <x-bel-alert type="info">
            Next up: <strong>Module 2 (Public Corporate Landing Page)</strong> replaces <code>/</code> while keeping this design system at <code>/design-system</code>.
        </x-bel-alert>
        <x-slot:footer>
            <button type="button" class="btn btn-bel-outline" data-bs-dismiss="modal">Close</button>
            <button type="button" class="btn btn-bel-primary" data-bs-dismiss="modal">Looks Good</button>
        </x-slot:footer>
    </x-bel-modal>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const ctx = document.getElementById('m1OfflineChart');
        if (!ctx || !window.Chart) return;
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Foundation', 'Upcoming UI', 'Security & DB'],
                datasets: [{
                    data: [100, 45, 55],
                    backgroundColor: ['#0A2540', '#1565C0', '#C89B3C'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } }
                }
            }
        });
    });
</script>
@endpush
