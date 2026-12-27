import { showToast } from './dialog';
import { setBusy } from './dom-actions';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

document.querySelectorAll('[data-event-rsvp]').forEach((button) => {
    button.addEventListener('click', async () => {
        if (button.disabled) return;
        setBusy(button, true);
        try {
            const response = await fetch(`/events/${button.dataset.eventRsvp}/rsvp`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': csrf,
                },
                body: new URLSearchParams({ status: button.dataset.status }),
            });
            if (!response.ok) throw new Error((await response.json().catch(() => ({}))).message || 'Unable to update RSVP.');
            document.querySelectorAll('[data-event-rsvp]').forEach((item) => {
                item.className = 'rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold dark:border-slate-700';
                item.setAttribute('aria-pressed', 'false');
            });
            button.className = 'rounded-xl bg-primary-500 px-4 py-2 text-sm font-bold text-white';
            button.setAttribute('aria-pressed', 'true');
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            setBusy(button, false);
        }
    });
});
