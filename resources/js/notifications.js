const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

async function notificationRequest(url, method = 'POST') {
    const response = await fetch(url, {
        method,
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
    });
    if (!response.ok) throw new Error('Unable to update notifications.');
    return response.json();
}

document.querySelectorAll('[data-notification-read]').forEach((button) => {
    button.addEventListener('click', async () => {
        await notificationRequest(`/notifications/${button.dataset.notificationRead}/read`);
        button.classList.remove('border-indigo-100', 'bg-indigo-50');
    });
});

document.querySelector('[data-mark-all-read]')?.addEventListener('click', async (event) => {
    await notificationRequest('/notifications/read-all');
    event.currentTarget.textContent = 'All caught up';
});
