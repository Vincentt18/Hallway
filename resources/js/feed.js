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
            button.classList.toggle('text-primary-600', data.liked);
            button.classList.toggle('text-slate-500', !data.liked);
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
            const author = document.createElement('span');
            author.className = 'font-semibold';
            author.textContent = data.comment.author;
            comment.append(author, document.createTextNode(` ${data.comment.body}`));
            if (data.warning) {
                const note = document.createElement('p');
                note.className = 'mt-1 text-xs text-amber-600';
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

document.querySelectorAll('[data-reply-comment]').forEach((button) => {
    button.addEventListener('click', () => {
        const card = button.closest('article');
        const form = card?.querySelector('[data-comment-form]');
        if (form) form.querySelector('[name="parent_id"]').value = button.dataset.replyComment;
        form?.querySelector('[name="body"]')?.focus();
    });
});
