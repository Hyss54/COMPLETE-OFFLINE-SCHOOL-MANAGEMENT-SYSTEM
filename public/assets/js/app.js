/**
 * EduCore Offline SMS — Client Shell & LAN Resilience
 * Zero external network calls; communicates strictly with local school server.
 */
(function () {
    'use strict';

    const healthUrl = document.querySelector('meta[name="sms-health-url"]')?.content;
    const statusBadge = document.getElementById('lan-server-status');
    const offlineBanner = document.getElementById('lan-offline-banner');
    const sidebar = document.getElementById('smsSidebar');
    const sidebarToggle = document.getElementById('smsSidebarToggle');

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
        });
    }

    // Confirm dialog helper for destructive/sensitive actions
    document.addEventListener('submit', function (event) {
        const form = event.target;
        const msg = form.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            event.preventDefault();
            return false;
        }
        // Prevent accidental double submissions over slow LAN links
        const submitBtn = form.querySelector('button[type="submit"][data-lock-submit]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.dataset.originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing...';
        }
    });

    // Local draft persistence for forms marked data-offline-draft
    document.querySelectorAll('form[data-offline-draft]').forEach(function (form) {
        const key = 'sms_draft_' + window.location.pathname + '_' + (form.getAttribute('id') || 'form');
        const saved = localStorage.getItem(key);
        if (saved) {
            try {
                const data = JSON.parse(saved);
                Object.keys(data).forEach(function (name) {
                    const el = form.elements.namedItem(name);
                    if (el && !el.value && el.type !== 'password' && el.name !== '_token') {
                        el.value = data[name];
                    }
                });
            } catch (e) { /* ignore malformed draft */ }
        }
        form.addEventListener('input', function () {
            const payload = {};
            Array.from(form.elements).forEach(function (el) {
                if (el.name && el.type !== 'password' && el.name !== '_token') {
                    payload[el.name] = el.value;
                }
            });
            localStorage.setItem(key, JSON.stringify(payload));
        });
        form.addEventListener('submit', function () {
            localStorage.removeItem(key);
        });
    });

    // Periodic LAN server & MariaDB health poll
    async function checkServerHealth() {
        if (!healthUrl || !statusBadge) return;
        try {
            const controller = new AbortController();
            const timer = setTimeout(() => controller.abort(), 4500);
            const resp = await fetch(healthUrl, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                cache: 'no-store',
                signal: controller.signal
            });
            clearTimeout(timer);
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const data = await resp.json();
            if (data.database === 'connected') {
                statusBadge.className = 'sms-status-pill online';
                statusBadge.innerHTML = '<i class="bi bi-hdd-network-fill"></i> LAN Server &amp; DB Online';
                if (offlineBanner) offlineBanner.classList.add('d-none');
            } else {
                statusBadge.className = 'sms-status-pill offline';
                statusBadge.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Database Disconnected';
                if (offlineBanner) offlineBanner.classList.remove('d-none');
            }
        } catch (err) {
            statusBadge.className = 'sms-status-pill offline';
            statusBadge.innerHTML = '<i class="bi bi-wifi-off"></i> Server Unreachable';
            if (offlineBanner) offlineBanner.classList.remove('d-none');
        }
    }

    if (healthUrl) {
        setInterval(checkServerHealth, 25000);
    }
})();
