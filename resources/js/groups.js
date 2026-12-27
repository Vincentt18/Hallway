import { showToast } from './dialog';
import { setBusy } from './dom-actions';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

document.querySelectorAll('[data-group-join]').forEach((button) => {
    button.addEventListener('click', async () => {
        setBusy(button, true);
        try {
            const response = await fetch(`/groups/${button.dataset.groupJoin}/join`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            });
            if (!response.ok) throw new Error((await response.json()).message || 'Unable to join group.');
            const data = await response.json();
            setBusy(button, false);
            button.disabled = true;
            button.textContent = data.status === 'pending' ? 'Requested' : 'Joined';
        } catch (error) {
            showToast(error.message, 'error');
            setBusy(button, false);
        }
    });
});
