import { alertDialog, showToast } from './dialog';
import { clearDraft } from './drafts';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

async function sendChat(form) {
    const response = await fetch(form.action, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: new FormData(form),
    });
    if (!response.ok) throw new Error((await response.json().catch(() => ({}))).message || 'Unable to send message.');
    return response.json();
}

function element(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
}

const chatForm = document.querySelector('[data-chat-form]');
const chatMessages = document.querySelector('#chat-messages');

if (chatMessages) {
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

if (chatForm && chatMessages) {
    let lastId = Number(chatMessages.dataset.lastId || 0);
    const conversationId = chatMessages.dataset.conversation;
    const isGroup = chatMessages.dataset.group === '1';
    const days = chatMessages.querySelectorAll('[data-day]');
    let lastDay = days.length ? days[days.length - 1].dataset.day : null;
    const input = chatForm.querySelector('[data-chat-input]');
    const imageInput = chatForm.querySelector('[data-chat-image]');
    const attachment = chatForm.querySelector('[data-chat-attachment]');
    const attachmentName = chatForm.querySelector('[data-chat-attachment-name]');
    const submit = chatForm.querySelector('button[type="submit"]');
    const seen = document.querySelector('[data-chat-seen]');

    const nearBottom = () => chatMessages.scrollHeight - chatMessages.scrollTop - chatMessages.clientHeight < 120;

    // Same markup as resources/views/messages/partials/message.blade.php.
    const appendMessage = (message) => {
        lastId = Math.max(lastId, message.id);
        // The send response and the next poll can both carry the same message.
        if (chatMessages.querySelector(`[data-message-id="${message.id}"]`)) return;

        const mine = message.sender_id === window.SCHOOLCONNECT_USER_ID;
        const stick = mine || nearBottom();
        chatMessages.querySelector('[data-chat-empty]')?.remove();

        if (message.day && message.day !== lastDay) {
            lastDay = message.day;
            const separator = element('div', 'flex justify-center pt-2');
            separator.dataset.day = message.day;
            separator.append(element('span', 'rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300', message.day_label));
            chatMessages.append(separator);
        }

        const row = element('div', `flex ${mine ? 'justify-end' : 'justify-start'}`);
        row.dataset.messageId = String(message.id);
        const column = element('div', `flex max-w-[85%] flex-col sm:max-w-[70%] ${mine ? 'items-end' : 'items-start'}`);
        if (isGroup && !mine) {
            column.append(element('span', 'mb-0.5 px-1 text-xs font-semibold text-slate-500 dark:text-slate-400', message.sender));
        }
        const bubble = element('div', `break-words rounded-2xl px-4 py-2 text-sm ${mine ? 'rounded-br-md bg-primary-500 text-white' : 'rounded-bl-md bg-slate-100 dark:bg-slate-800'}`);
        if (message.body) bubble.append(element('p', 'whitespace-pre-line', message.body));
        if (message.image_url) {
            const link = element('a', 'block');
            link.href = message.image_url;
            link.target = '_blank';
            link.rel = 'noopener';
            const image = element('img', `${message.body ? 'mt-2' : ''} max-h-64 rounded-xl`);
            image.src = message.image_url;
            image.alt = `Picture sent by ${mine ? 'you' : message.sender}`;
            link.append(image);
            bubble.append(link);
        }
        column.append(bubble);
        const meta = element('div', 'mt-1 flex items-center gap-2 px-1 text-[11px] text-slate-500 dark:text-slate-400');
        const time = element('time', '', message.time || '');
        if (message.iso) time.dateTime = message.iso;
        meta.append(time);
        if (!mine) {
            // Handled by reports.js, which listens on the whole page.
            const report = element('button', 'font-semibold hover:text-rose-600 dark:hover:text-rose-300', 'Report');
            report.type = 'button';
            report.dataset.report = 'message';
            report.dataset.reportId = String(message.id);
            report.setAttribute('aria-label', `Report message from ${message.sender}`);
            meta.append(report);
        }
        column.append(meta);
        row.append(column);
        chatMessages.append(row);

        if (stick) chatMessages.scrollTop = chatMessages.scrollHeight;

        // Keep this chat's line in the list beside it up to date.
        const preview = document.querySelector(`[data-chat-preview="${conversationId}"]`);
        if (preview) preview.textContent = `${mine ? 'You: ' : ''}${message.body || 'Photo'}`;
    };

    const resizeInput = () => {
        if (!input) return;
        input.style.height = 'auto';
        input.style.height = `${Math.min(input.scrollHeight, 128)}px`;
    };

    const showAttachment = () => {
        const file = imageInput?.files?.[0];
        attachment?.classList.toggle('hidden', !file);
        attachment?.classList.toggle('flex', Boolean(file));
        if (attachmentName) attachmentName.textContent = file ? file.name : '';
    };

    input?.addEventListener('input', resizeInput);
    // Enter sends; Shift+Enter (or Enter while an input method is composing) adds a new line.
    input?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            chatForm.requestSubmit();
        }
    });
    imageInput?.addEventListener('change', () => {
        const file = imageInput.files?.[0];
        if (file && file.size > 2048 * 1024) {
            alertDialog({ title: 'That picture is too big', message: 'Please choose one under 2 MB.' });
            imageInput.value = '';
        }
        showAttachment();
    });
    chatForm.querySelector('[data-chat-attachment-clear]')?.addEventListener('click', () => {
        imageInput.value = '';
        showAttachment();
        input?.focus();
    });

    chatForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!input?.value.trim() && !imageInput?.files?.length) {
            input?.focus();
            return;
        }
        submit.disabled = true;
        try {
            const data = await sendChat(chatForm);
            appendMessage(data.message);
            // A new message hasn't been seen yet; the next check says when it is.
            if (seen) seen.textContent = '';
            chatForm.reset();
            if (input?.dataset.draft) clearDraft(input.dataset.draft);
            showAttachment();
            resizeInput();
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            submit.disabled = false;
            input?.focus();
        }
    });

    // Checking for new messages. Quick while the chat is busy, slower and slower while it's
    // quiet (every request costs something on hosts such as Vercel), quick again as soon as
    // anyone writes, and paused while the tab is hidden.
    const FAST_MS = 4_000;
    const SLOW_MS = 30_000;
    let delay = FAST_MS;
    let timer = null;
    let polling = false;
    let stopped = false;

    const schedule = () => {
        window.clearTimeout(timer);
        if (!stopped && !document.hidden) timer = window.setTimeout(poll, delay);
    };
    const speedUp = () => {
        if (delay === FAST_MS) return;
        delay = FAST_MS;
        schedule();
    };

    async function poll() {
        if (polling || stopped || document.hidden) return;
        polling = true;
        try {
            const response = await fetch(`/messages/${conversationId}/fetch?after=${lastId}`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            });
            // Signed out or no longer in this chat: stop asking.
            if (response.redirected || [401, 403, 404, 419].includes(response.status)) {
                stopped = true;
                return;
            }
            const data = response.ok ? await response.json() : { messages: [] };
            const messages = data.messages || [];
            messages.forEach(appendMessage);
            if (seen && 'seen' in data) seen.textContent = data.seen || '';
            delay = messages.length ? FAST_MS : Math.min(Math.round(delay * 1.5), SLOW_MS);
        } catch (_) {
            // Offline for a moment: wait longer before the next try.
            delay = Math.min(delay * 2, SLOW_MS);
        } finally {
            polling = false;
            schedule();
        }
    }

    // Typing or sending means a reply is likely soon.
    input?.addEventListener('input', speedUp);
    chatForm.addEventListener('submit', speedUp);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            window.clearTimeout(timer);
            return;
        }
        delay = FAST_MS;
        poll();
    });
    schedule();
}
