/* ============================================================================
 * BEL SBU Portal — Offline Live Polling Client (Module 10)
 * Always sends `X-BEL-Background-Poll: 1` so the server NEVER counts polling
 * as user activity against the 30-minute inactivity timeout.
 * Stops automatically and redirects to /login on HTTP 401.
 * ============================================================================ */
(function () {
    'use strict';

    const POLL_URL = '/notifications/poll';
    const INTERVAL_MS = 30000;
    let timerId = null;

    function updateBadge(id, count) {
        const el = document.getElementById(id);
        if (!el) return;
        const n = Number(count || 0);
        el.textContent = String(n);
        el.style.display = n > 0 ? '' : 'none';
    }

    async function poll() {
        if (document.hidden) return;
        try {
            const res = await fetch(POLL_URL, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-BEL-Background-Poll': '1',
                },
            });

            if (res.status === 401) {
                if (timerId) clearInterval(timerId);
                const data = await res.json().catch(() => ({}));
                window.location.href = data.redirect || '/login';
                return;
            }
            if (!res.ok) return;

            const data = await res.json();
            updateBadge('topbarNotifBadge', data.unread_notifications);
            updateBadge('topbarMailBadge', data.unread_mail);
            updateBadge('mailInboxBadge', data.unread_mail);
        } catch (_) {
            // Silent retry next interval if local LAN drops momentarily
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!document.body.dataset.belPollEnabled) return;
        timerId = setInterval(poll, INTERVAL_MS);
    });
})();
