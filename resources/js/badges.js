// Keeps the unread badges (the bell, Messages and the admin counts) and the tab title up to
// date while a page stays open, so nobody has to reload to see that a friend wrote. Asks the
// server once a minute, only while the tab is visible, and straight away on coming back to it.

const POLL_MS = 60_000;
const meta = document.querySelector('meta[name="badge-counts"]');
const baseTitle = document.title.replace(/^\(\d+\+?\)\s*/, '');
let stopped = false;
let lastAsked = 0;

function render(counts) {
    document.querySelectorAll('[data-badge]').forEach((badge) => {
        const count = Number(counts[badge.dataset.badge] ?? 0);
        badge.classList.toggle('hidden', count <= 0);
        // Empty at zero, so a hidden badge adds nothing to its link's text.
        const label = badge.querySelector('[data-badge-count]');
        if (label) {
            const max = Number(badge.dataset.badgeMax || 99);
            label.textContent = count <= 0 ? '' : (count > max ? `${max}+` : String(count));
        }
        const spoken = badge.querySelector('[data-badge-sr]');
        if (spoken) spoken.textContent = count > 0 ? ` ${spoken.dataset.badgeSr}` : '';
    });
    const unread = Number(counts.messages ?? 0) + Number(counts.notifications ?? 0);
    document.title = unread > 0 ? `(${unread > 99 ? '99+' : unread}) ${baseTitle}` : baseTitle;
}

async function refresh() {
    if (stopped || document.visibilityState !== 'visible') return;
    // Coming back to the tab fires both "visible" and "focus": ask once.
    if (Date.now() - lastAsked < 5_000) return;
    lastAsked = Date.now();
    try {
        const response = await fetch('/badges', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        // Signed out, or sent to the login page: stop asking.
        if (response.redirected || [401, 403, 419].includes(response.status)) {
            stopped = true;
            return;
        }
        if (response.ok) render(await response.json());
    } catch {
        // Offline for a moment: try again next time.
    }
}

if (meta) {
    try {
        render(JSON.parse(meta.content));
    } catch {
        // Leave the badges as the page drew them.
    }
    window.setInterval(refresh, POLL_MS);
    document.addEventListener('visibilitychange', refresh);
    // Opening a chat or a notification in another tab changes the counts: catch up on return.
    window.addEventListener('focus', refresh);
}

export { render as renderBadges, refresh as refreshBadges };
