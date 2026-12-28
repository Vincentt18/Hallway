import { showToast } from './dialog';
import { setBusy } from './dom-actions';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

// Bar widths come from data-percent: inline style attributes are blocked by the CSP.
document.querySelectorAll('[data-poll-bar][data-percent]').forEach((bar) => {
    bar.style.width = `${bar.dataset.percent}%`;
});

document.querySelectorAll('[data-poll-option]').forEach((button) => {
    button.addEventListener('click', async () => {
        const poll = button.closest('[data-poll]');
        if (button.disabled) return;
        setBusy(button, true);
        try {
            const response = await fetch(`/polls/${poll.dataset.poll}/vote`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': csrf,
                },
                body: new URLSearchParams({ option_id: button.dataset.pollOption }),
            });
            if (!response.ok) throw new Error((await response.json().catch(() => ({}))).message || 'Unable to vote.');
            const data = await response.json();
            setBusy(button, false);
            poll.querySelectorAll('[data-poll-option]').forEach((option) => {
                option.disabled = true;
            });
            button.querySelector('[data-poll-mine]')?.classList.remove('hidden');
            const votes = poll.querySelector('[data-poll-votes]');
            if (votes) {
                const total = data.results ? data.results.reduce((sum, result) => sum + result.count, 0) : Number(votes.dataset.pollVotes) + 1;
                votes.dataset.pollVotes = total;
                votes.textContent = `${total} ${total === 1 ? 'vote' : 'votes'}`;
            }
            // A quiz still open: no results (they would give the answer away), just a note.
            if (!data.results) {
                showToast(data.message || 'Answer saved.');
                return;
            }
            data.results.forEach((result) => {
                const option = poll.querySelector(`[data-poll-option="${result.id}"]`);
                if (!option) return;
                const percent = option.querySelector('[data-poll-percent]');
                if (percent) percent.textContent = `${result.percent}%`;
                const bar = option.querySelector('[data-poll-bar]');
                if (!bar) return;
                bar.style.width = '0%';
                requestAnimationFrame(() => {
                    bar.style.transition = 'width .55s ease-out';
                    bar.style.width = `${result.percent}%`;
                });
            });
        } catch (error) {
            setBusy(button, false);
            showToast(error.message, 'error');
        }
    });
});
