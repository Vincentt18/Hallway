const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

document.querySelectorAll('[data-event-rsvp]').forEach((button) => {
    button.addEventListener('click', async () => {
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
            if (!response.ok) throw new Error('Unable to update RSVP.');
            document.querySelectorAll('[data-event-rsvp]').forEach((item) => {
                item.className = 'rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold dark:border-slate-700';
            });
            button.className = 'rounded-xl bg-primary-500 px-4 py-2 text-sm font-bold text-white';
        } catch (error) {
            window.alert(error.message);
        }
    });
});
