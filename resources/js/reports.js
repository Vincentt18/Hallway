import { reportDialog, showToast } from './dialog';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
const NAMES = {
    post: 'this post',
    comment: 'this comment',
    user: 'this person',
    message: 'this message',
    lost_found: 'this Lost & found post',
    event: 'this event',
    group: 'this group',
    group_file: 'this file',
    question: 'this question',
    tutoring: 'this tutoring post',
};

// Listens on the whole page, so Report buttons added later also work: comments loaded by
// "View all comments" and chat messages that arrive live. Only report buttons count
// (button[data-report][data-report-id]); admin report cards also carry data-report.
document.addEventListener('click', async (event) => {
    const button = event.target.closest?.('button[data-report][data-report-id]');
    if (!button) return;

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
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(response.status === 429
                ? "You've sent a lot of reports in a short time. Please wait a minute and try again."
                : data.message || "Your report couldn't be sent. Please try again.");
        }
        showToast(data.message || 'Thanks. Your report was sent to the school administrators.');
        button.textContent = 'Reported';
        button.disabled = true;
    } catch (error) {
        showToast(error.message, 'error');
    }
});
