import { confirmDialog, showToast } from './dialog';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

async function friendRequest(url, method = 'POST') {
    const response = await fetch(url, {
        method,
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
    });
    if (!response.ok) throw new Error((await response.json().catch(() => ({}))).message || 'Unable to update friend.');
    return response.json();
}

// The friend button (resources/views/components/friend-button.blade.php): every action
// returns the button's new markup, which replaces the old one in place.
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-friend-action]');
    if (!button) return;
    const wrapper = button.closest('[data-friend-button]');
    const userId = button.dataset.user;
    // The new button must keep the old one's shape: full width, or compact ("Add").
    const options = new URLSearchParams();
    if (wrapper?.dataset.full) options.set('full', '1');
    if (wrapper?.dataset.compact) options.set('compact', '1');
    const full = options.toString() ? `?${options}` : '';
    const requests = {
        send: () => friendRequest(`/friends/${userId}${full}`),
        cancel: () => friendRequest(`/friends/${userId}${full}`, 'DELETE'),
        accept: () => friendRequest(`/friendships/${button.dataset.friendship}/accepted${full}`, 'PATCH'),
        decline: () => friendRequest(`/friendships/${button.dataset.friendship}/declined${full}`, 'PATCH'),
    };
    const action = requests[button.dataset.friendAction];
    if (!action) return;

    wrapper?.querySelectorAll('button').forEach((each) => { each.disabled = true; });
    button.classList.add('is-busy');
    try {
        const data = await action();
        if (wrapper && data.html) {
            const template = document.createElement('template');
            template.innerHTML = data.html.trim();
            const replacement = template.content.firstElementChild;
            if (replacement) {
                replacement.className = `${replacement.className} ${[...wrapper.classList].filter((name) => !replacement.classList.contains(name)).join(' ')}`.trim();
                wrapper.replaceWith(replacement);
                replacement.querySelector('button')?.focus();
            }
        }
    } catch (error) {
        showToast(error.message, 'error');
        button.classList.remove('is-busy');
        wrapper?.querySelectorAll('button').forEach((each) => { each.disabled = false; });
    }
});

document.querySelectorAll('[data-remove-friend]').forEach((button) => {
    button.addEventListener('click', async () => {
        const name = button.closest('.rounded-xl')?.querySelector('.truncate')?.textContent.trim();
        const ok = await confirmDialog({
            title: name ? `Remove ${name} as a friend?` : 'Remove this friend?',
            message: "They won't be told. You can send a new friend request later.",
            confirmLabel: 'Remove',
            danger: true,
        });
        if (!ok) return;
        try {
            await friendRequest(`/friends/${button.dataset.removeFriend}`, 'DELETE');
            button.closest('.rounded-xl')?.remove();
        } catch (error) {
            showToast(error.message, 'error');
        }
    });
});
