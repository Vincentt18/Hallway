const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

function escapeText(value) {
    const element = document.createElement('span');
    element.textContent = value;
    return element.outerHTML;
}

async function sendChat(form) {
    const response = await fetch(form.action, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: new FormData(form),
    });
    if (!response.ok) throw new Error((await response.json().catch(() => ({}))).message || 'Unable to send message.');
    return response.json();
}

const chatForm = document.querySelector('[data-chat-form]');
const chatMessages = document.querySelector('#chat-messages');
if (chatForm && chatMessages) {
    chatMessages.scrollTop = chatMessages.scrollHeight;
    let lastId = Number(chatMessages.dataset.lastId || 0);

    const appendMessage = (message) => {
        const row = document.createElement('div');
        row.className = `flex ${message.sender_id === window.SCHOOLCONNECT_USER_ID ? 'justify-end' : 'justify-start'}`;
        const bubble = document.createElement('div');
        bubble.className = `max-w-[75%] rounded-2xl px-4 py-2 text-sm ${message.sender_id === window.SCHOOLCONNECT_USER_ID ? 'bg-primary-500 text-white' : 'bg-slate-100 dark:bg-slate-800'}`;
        bubble.dataset.messageId = String(message.id);
        if (message.body) bubble.append(document.createTextNode(message.body));
        if (message.image_url) {
            const image = document.createElement('img');
            image.src = message.image_url;
            image.alt = 'Chat image';
            image.className = 'mt-2 max-h-64 rounded-xl';
            bubble.append(image);
        }
        row.append(bubble);
        chatMessages.append(row);
        lastId = Math.max(lastId, message.id);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    };

    chatForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = chatForm.querySelector('button');
        submit.disabled = true;
        try {
            const data = await sendChat(chatForm);
            appendMessage(data.message);
            chatForm.reset();
        } catch (error) {
            window.alert(error.message);
        } finally {
            submit.disabled = false;
        }
    });

    const conversationId = chatMessages.dataset.conversation;
    window.setInterval(async () => {
        try {
            const response = await fetch(`/messages/${conversationId}/fetch?after=${lastId}`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            });
            if (!response.ok) return;
            const data = await response.json();
            data.messages.forEach(appendMessage);
        } catch (_) {
            // Polling failures are retried on the next interval.
        }
    }, 4000);
}
