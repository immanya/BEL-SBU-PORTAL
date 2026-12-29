/* ============================================================================
 * BEL SBU Project Management Portal — Core UI Controller (Module 1)
 * Pure Vanilla JavaScript — zero external dependencies, 100% offline safe.
 * ============================================================================ */

(function () {
    'use strict';

    const prefersReducedMotion = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* 1. Sidebar Toggle (Desktop collapse & Mobile slide-over drawer) */
    function initSidebar() {
        const toggles = document.querySelectorAll('[data-bel-sidebar-toggle]');
        const backdrop = document.querySelector('[data-bel-sidebar-backdrop]');
        const isMobile = () => window.innerWidth < 992;

        // Restore desktop preference
        try {
            if (!isMobile() && localStorage.getItem('bel_sidebar_collapsed') === '1') {
                document.body.classList.add('bel-sidebar-collapsed');
            }
        } catch (_) { /* storage disabled — safe fallback */ }

        toggles.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (isMobile()) {
                    document.body.classList.toggle('bel-sidebar-open');
                } else {
                    const collapsed = document.body.classList.toggle('bel-sidebar-collapsed');
                    try {
                        localStorage.setItem('bel_sidebar_collapsed', collapsed ? '1' : '0');
                    } catch (_) { /* ignore */ }
                }
            });
        });

        if (backdrop) {
            backdrop.addEventListener('click', () => {
                document.body.classList.remove('bel-sidebar-open');
            });
        }

        window.addEventListener('resize', () => {
            if (!isMobile()) {
                document.body.classList.remove('bel-sidebar-open');
            }
        });
    }

    /* 2. Progress Bar Entrance Animation */
    function initProgressBars() {
        const bars = document.querySelectorAll('.bel-progress-bar[data-progress]');
        bars.forEach((bar) => {
            const raw = parseFloat(bar.getAttribute('data-progress'));
            const pct = Number.isFinite(raw) ? Math.min(100, Math.max(0, raw)) : 0;
            if (prefersReducedMotion) {
                bar.style.width = pct + '%';
            } else {
                requestAnimationFrame(() => {
                    setTimeout(() => { bar.style.width = pct + '%'; }, 120);
                });
            }
        });
    }

    /* 3. Animated Numeric Counters */
    function initCounters() {
        const counters = document.querySelectorAll('[data-bel-counter]');
        counters.forEach((el) => {
            const target = parseFloat(el.getAttribute('data-bel-counter'));
            const suffix = el.getAttribute('data-bel-suffix') || '';
            const decimals = parseInt(el.getAttribute('data-bel-decimals') || '0', 10);
            if (!Number.isFinite(target)) return;

            if (prefersReducedMotion) {
                el.textContent = target.toFixed(decimals) + suffix;
                return;
            }

            const duration = 700;
            const startTime = performance.now();

            function tick(now) {
                const progress = Math.min((now - startTime) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = (target * eased).toFixed(decimals) + suffix;
                if (progress < 1) {
                    requestAnimationFrame(tick);
                } else {
                    el.textContent = target.toFixed(decimals) + suffix;
                }
            }

            requestAnimationFrame(tick);
        });
    }

    /* 4. Scroll Reveal Observer */
    function initScrollReveal() {
        const items = document.querySelectorAll('.bel-reveal');
        if (!items.length) return;

        if (prefersReducedMotion || !('IntersectionObserver' in window)) {
            items.forEach((el) => el.classList.add('is-visible'));
            return;
        }

        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        items.forEach((el) => observer.observe(el));
    }

    /* 5. Password Visibility Toggle Helper (reused by Module 3 Auth) */
    function initPasswordToggles() {
        document.querySelectorAll('[data-bel-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-bel-toggle-password');
                const input = document.getElementById(targetId);
                if (!input) return;
                const isPwd = input.type === 'password';
                input.type = isPwd ? 'text' : 'password';
                btn.setAttribute('aria-pressed', String(isPwd));
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
                }
            });
        });
    }

    /* 6. Auto-dismiss Flash Alerts (only if marked data-bel-autodismiss) */
    function initAutoDismissAlerts() {
        document.querySelectorAll('[data-bel-autodismiss]').forEach((alert) => {
            const ms = parseInt(alert.getAttribute('data-bel-autodismiss'), 10) || 5000;
            setTimeout(() => {
                if (window.bootstrap && bootstrap.Alert) {
                    bootstrap.Alert.getOrCreateInstance(alert).close();
                } else {
                    alert.remove();
                }
            }, ms);
        });
    }

    /* 7. Live Password Strength Meter & Policy Checklist (Module 3) */
    function initPasswordStrength() {
        const input = document.querySelector('[data-bel-strength-target]');
        const bar = document.getElementById('pwdStrengthBar');
        const rulesList = document.getElementById('pwdRules');
        if (!input || !bar) return;

        function evaluate() {
            const val = input.value || '';
            const checks = {
                len: val.length >= 10,
                upper: /[A-Z]/.test(val) && /[a-z]/.test(val),
                num: /[0-9]/.test(val),
                sym: /[^A-Za-z0-9]/.test(val),
            };

            let score = 0;
            Object.entries(checks).forEach(([key, ok]) => {
                if (ok) score++;
                if (rulesList) {
                    const li = rulesList.querySelector(`[data-rule="${key}"]`);
                    if (li) {
                        li.classList.toggle('is-pass', ok);
                        const icon = li.querySelector('i');
                        if (icon) icon.className = ok ? 'bi bi-check-circle-fill me-1' : 'bi bi-circle me-1';
                    }
                }
            });

            const pct = (score / 4) * 100;
            bar.style.width = pct + '%';
            bar.style.backgroundColor = score <= 1 ? '#B83227'
                : score === 2 ? '#A76D09'
                : score === 3 ? '#1565C0'
                : '#0E7C61';
        }

        input.addEventListener('input', evaluate);
        evaluate();
    }

    /* 8. Accessibility Text Size Toggle (A- / A / A+ — classic PSU header feature) */
    function initFontSizeToggle() {
        const buttons = document.querySelectorAll('[data-bel-font-size]');
        if (!buttons.length) return;
        const root = document.documentElement;

        function apply(size) {
            root.classList.remove('bel-fs-sm', 'bel-fs-lg');
            if (size === 'sm') root.classList.add('bel-fs-sm');
            if (size === 'lg') root.classList.add('bel-fs-lg');
            buttons.forEach((b) => b.classList.toggle('active', b.getAttribute('data-bel-font-size') === size));
            try { localStorage.setItem('bel_font_size', size); } catch (_) { /* ignore */ }
        }

        try {
            const saved = localStorage.getItem('bel_font_size');
            if (saved === 'sm' || saved === 'lg' || saved === 'md') apply(saved);
        } catch (_) { /* ignore */ }

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => apply(btn.getAttribute('data-bel-font-size') || 'md'));
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initSidebar();
        initProgressBars();
        initCounters();
        initScrollReveal();
        initPasswordToggles();
        initAutoDismissAlerts();
        initPasswordStrength();
        initFontSizeToggle();
    });
})();
