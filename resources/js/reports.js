const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

document.querySelectorAll('[data-report]').forEach((button) => {
    button.addEventListener('click', async () => {
        const reason = window.prompt('Why are you reporting this?', 'Spam or inappropriate content');
        if (!reason) return;
        const details = window.prompt('Additional details (optional)', '') || '';
        try {
            const response = await fetch('/reports', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': csrf,
                },
                body: new URLSearchParams({
                    type: button.dataset.report,
                    id: button.dataset.reportId,
                    reason,
                    details,
                }),
            });
            if (!response.ok) throw new Error((await response.json().catch(() => ({}))).message || 'Unable to submit report.');
            window.alert('Report submitted for review.');
        } catch (error) {
            window.alert(error.message);
        }
    });
});
