import { heartPop, toastIn } from './animations';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

async function request(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf,
            ...(options.headers || {}),
        },
    });
    if (!response.ok) {
        const data = await response.json().catch(() => ({}));
        throw new Error(data.message || 'Unable to complete that action.');
    }
    return response.json();
}

document.querySelectorAll('[data-like-post]').forEach((button) => {
    button.addEventListener('click', async () => {
        try {
            const postId = button.dataset.likePost;
            const data = await request(`/posts/${postId}/like`, { method: 'POST' });
            ['text-primary-600', 'dark:text-primary-300'].forEach((name) => button.classList.toggle(name, data.liked));
            ['text-slate-500', 'dark:text-slate-400'].forEach((name) => button.classList.toggle(name, !data.liked));
            button.querySelector('[data-like-count]').textContent = data.count;
            heartPop(button);
        } catch (error) {
            window.alert(error.message);
        }
    });
});

document.querySelectorAll('[data-comment-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const postId = form.dataset.commentForm;
        const input = form.querySelector('input[name="body"]');
        const container = document.querySelector(`[data-comments="${postId}"]`);
        const submit = form.querySelector('button');
        submit.disabled = true;
        try {
            const data = await request(form.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    body: input.value,
                    parent_id: form.querySelector('[name="parent_id"]')?.value || '',
                }),
            });
            const comment = document.createElement('div');
            comment.className = 'rounded-xl bg-slate-50 px-3 py-2 text-sm dark:bg-slate-800';
            // Server-rendered (and escaped) by the same template as existing comments.
            comment.innerHTML = data.html;
            if (data.warning) {
                const note = document.createElement('p');
                note.className = 'mt-1 text-xs text-amber-700 dark:text-amber-400';
                note.textContent = 'A moderator will review the wording.';
                comment.append(note);
            }
            container.appendChild(comment);
            input.value = '';
        } catch (error) {
            window.alert(error.message);
        } finally {
            submit.disabled = false;
        }
    });
});

document.querySelectorAll('[data-delete-post]').forEach((button) => {
    button.addEventListener('click', async () => {
        if (!window.confirm('Delete this post?')) return;
        try {
            await request(`/posts/${button.dataset.deletePost}`, { method: 'DELETE' });
            button.closest('article')?.remove();
        } catch (error) {
            window.alert(error.message);
        }
    });
});

document.querySelectorAll('[data-edit-post]').forEach((button) => {
    button.addEventListener('click', async () => {
        const body = window.prompt('Edit post', button.dataset.postBody || '');
        if (body === null) return;
        const params = new URLSearchParams({
            body,
            visibility: button.dataset.postVisibility || 'public',
        });
        if (button.dataset.postGroup) {
            params.set('group_id', button.dataset.postGroup);
        }
        try {
            await request(`/posts/${button.dataset.editPost}`, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params,
            });
            window.location.reload();
        } catch (error) {
            window.alert(error.message);
        }
    });
});

// Delegated so Reply buttons inside comments loaded later by "View all comments" also work.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-reply-comment]');
    if (!button) return;
    const form = button.closest('article')?.querySelector('[data-comment-form]');
    if (form) form.querySelector('[name="parent_id"]').value = button.dataset.replyComment;
    form?.querySelector('[name="body"]')?.focus();
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-load-comments]');
    if (!button) return;
    const container = document.querySelector(`[data-comments="${button.dataset.commentsTarget}"]`);
    if (!container) return;
    const label = button.textContent;
    button.disabled = true;
    button.textContent = 'Loading…';
    try {
        const data = await request(button.dataset.loadComments);
        // The HTML is rendered and escaped by the same Blade partial the page uses.
        container.innerHTML = data.html;
        button.remove();
    } catch (error) {
        button.disabled = false;
        button.textContent = label;
        window.alert(error.message);
    }
});
