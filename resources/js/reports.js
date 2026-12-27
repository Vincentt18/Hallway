import { reportDialog, showToast } from './dialog';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
const NAMES = { post: 'this post', comment: 'this comment', user: 'this person', message: 'this message' };

// Report buttons only (button[data-report][data-report-id]); admin report cards also carry
// data-report and must not open the form.
document.querySelectorAll('button[data-report][data-report-id]').forEach((button) => {
    button.addEventListener('click', async () => {
        const answer = await reportDialog(NAMES[button.dataset.report] || 'this');
        if (!answer) return;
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
                    reason: answer.reason,
                    details: answer.details || '',
                }),
            });
            if (!response.ok) throw new Error((await response.json().catch(() => ({}))).message || "Your report couldn't be sent. Please try again.");
            showToast('Thanks. Your report was sent to the school administrators.');
        } catch (error) {
            showToast(error.message, 'error');
        }
    });
});
