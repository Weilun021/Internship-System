/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */
(() => {
    const control = document.querySelector('[data-unread-status-url]');
    if (!control) return;
    const counts = (selector, value, label) => {
        if (!Number.isSafeInteger(value) || value < 0) return;
        document.querySelectorAll(selector).forEach(badge => {
            badge.hidden = value === 0;
            badge.textContent = String(value);
            badge.setAttribute('aria-label', `${value} ${label}`);
        });
    };
    const apply = data => {
        counts('[data-notification-count]', data.unreadNotifications, 'unread notifications');
        counts('[data-message-count]', data.unreadMessages, 'unread messages');
    };
    let version = 0;
    document.addEventListener('portal:unread', event => {
        version += 1;
        apply(event.detail);
    });
    let busy = false;
    const refresh = async () => {
        if (busy || document.hidden) return;
        busy = true;
        const startedVersion = version;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            const response = await fetch(control.dataset.unreadStatusUrl, {
                credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: { Accept: 'application/json' },
            });
            if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
            const data = await response.json();
            if (version === startedVersion) apply(data);
        } catch {
            // Keep the last confirmed count when the connection is unavailable.
        } finally {
            clearTimeout(timeout);
            busy = false;
        }
    };
    document.addEventListener('visibilitychange', refresh);
    document.addEventListener('portal:refresh-unread', refresh);
    window.addEventListener('focus', refresh);
    setInterval(refresh, 15000);
})();
