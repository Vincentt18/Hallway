const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

async function friendRequest(url, method = 'POST') {
    const response = await fetch(url, {
        method,
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
    });
    if (!response.ok) throw new Error((await response.json().catch(() => ({}))).message || 'Unable to update friend.');
    return response.json();
}

document.querySelectorAll('[data-send-friend]').forEach((button) => {
    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            await friendRequest(`/friends/${button.dataset.sendFriend}`);
            button.textContent = 'Request sent';
        } catch (error) {
            window.alert(error.message);
            button.disabled = false;
        }
    });
});

document.querySelectorAll('[data-friend-response]').forEach((button) => {
    button.addEventListener('click', async () => {
        try {
            await friendRequest(`/friendships/${button.dataset.friendResponse}/${button.dataset.status}`, 'PATCH');
            button.closest('.flex.items-center.justify-between')?.remove();
        } catch (error) {
            window.alert(error.message);
        }
    });
});

document.querySelectorAll('[data-remove-friend]').forEach((button) => {
    button.addEventListener('click', async () => {
        if (!window.confirm('Remove this friend?')) return;
        try {
            await friendRequest(`/friends/${button.dataset.removeFriend}`, 'DELETE');
            button.closest('.rounded-xl')?.remove();
        } catch (error) {
            window.alert(error.message);
        }
    });
});
