import { heartPop, toastIn } from './animations';
import { alertDialog, confirmDialog, promptDialog, showToast } from './dialog';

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

// Reactions. The heart button adds a heart or takes your reaction away; the smiley opens
// 👍 ❤️ 😂 😮, and picking the one you already left takes it away. Delegated, so it works on
// every post card the page shows.
function showReaction(article, data) {
    const button = article.querySelector('[data-like-post]');
    if (!button) return;
    const other = data.reaction && data.reaction !== 'love';
    // Colour and the filled heart follow aria-pressed (see post-card.blade.php).
    button.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
    button.dataset.reaction = data.reaction || '';
    button.title = data.liked ? 'Remove your reaction' : 'React with a heart';
    button.querySelector('[data-heart-icon]')?.classList.toggle('hidden', other);
    const emoji = button.querySelector('[data-reaction-emoji]');
    if (emoji) {
        const chosen = (data.reactions || []).find((item) => item.reaction === data.reaction);
        emoji.textContent = other && chosen ? chosen.emoji : '';
        emoji.classList.toggle('hidden', !other);
    }
    button.querySelector('[data-like-count]').textContent = data.count > 0 ? data.count : '';
    article.querySelectorAll('[data-reaction-choice]').forEach((choice) => {
        choice.setAttribute('aria-pressed', choice.dataset.reactionChoice === data.reaction ? 'true' : 'false');
    });
    const summary = article.querySelector('[data-reaction-summary]');
    if (summary) {
        summary.replaceChildren(...(data.reactions || []).map((item) => {
            const chip = document.createElement('span');
            chip.title = item.label;
            const face = document.createElement('span');
            face.setAttribute('aria-hidden', 'true');
            face.textContent = item.emoji;
            const spoken = document.createElement('span');
            spoken.className = 'sr-only';
            spoken.textContent = ` ${item.label}`;
            chip.append(face, ` ${item.count}`, spoken);
            return chip;
        }));
    }
    heartPop(button);
}

async function react(article, postId, reaction) {
    try {
        const data = await request(`/posts/${postId}/like`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(reaction ? { reaction } : {}),
        });
        showReaction(article, data);
    } catch (error) {
        showToast(error.message, 'error');
    }
}

document.addEventListener('click', (event) => {
    const like = event.target.closest('[data-like-post]');
    if (like) {
        react(like.closest('article') || document, like.dataset.likePost, null);
        return;
    }
    const choice = event.target.closest('[data-react]');
    if (choice) {
        react(choice.closest('article') || document, choice.dataset.react, choice.dataset.reactionChoice);
        return;
    }
    const save = event.target.closest('[data-save-post]');
    if (save) {
        (async () => {
            try {
                const data = await request(`/posts/${save.dataset.savePost}/save`, { method: 'POST' });
                save.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
                save.title = data.saved ? 'Remove from Saved' : 'Save for later';
                const label = save.querySelector('[data-save-label]');
                if (label) label.textContent = data.saved ? 'Saved' : 'Save';
                showToast(data.message);
            } catch (error) {
                showToast(error.message, 'error');
            }
        })();
    }
});

// The "3 comments" label under a post, kept right when comments are added or deleted.
function changeCommentCount(article, by) {
    const label = article?.querySelector('[data-comment-count]');
    if (!label) return;
    const count = Math.max(0, Number(label.dataset.commentCount || 0) + by);
    label.dataset.commentCount = count;
    label.textContent = count ? `${count} comment${count === 1 ? '' : 's'}` : 'Comment';
}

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
            container.classList.add('mt-2');
            container.appendChild(comment);
            changeCommentCount(form.closest('article'), 1);
            input.value = '';
            form.querySelector('[name="parent_id"]').value = '';
            input.placeholder = 'Write a comment...';
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            submit.disabled = false;
        }
    });
});

document.querySelectorAll('[data-delete-post]').forEach((button) => {
    button.addEventListener('click', async () => {
        const ok = await confirmDialog({
            title: 'Delete this post?',
            message: 'It will be removed for everyone, along with its comments and likes.',
            confirmLabel: 'Delete',
            danger: true,
        });
        if (!ok) return;
        try {
            await request(`/posts/${button.dataset.deletePost}`, { method: 'DELETE' });
            // On the post's own page there is nothing left to show: go back to the feed.
            const page = button.closest('[data-post-page]');
            if (page) {
                window.location.assign(page.dataset.postPage);
                return;
            }
            (button.closest('[data-scheduled-item]') || button.closest('article'))?.remove();
        } catch (error) {
            showToast(error.message, 'error');
        }
    });
});

document.querySelectorAll('[data-edit-post]').forEach((button) => {
    button.addEventListener('click', async () => {
        const body = await promptDialog({
            title: 'Edit post',
            label: 'Post',
            value: button.dataset.postBody || '',
            multiline: true,
            maxLength: 5000,
            confirmLabel: 'Save changes',
        });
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
            showToast(error.message, 'error');
        }
    });
});

// Comment forms stay hidden until someone chooses to comment or reply.
function openCommentForm(article, parentId = '') {
    const form = article?.querySelector('[data-comment-form]');
    if (!form) return;
    form.classList.remove('hidden');
    form.classList.add('flex');
    form.querySelector('[name="parent_id"]').value = parentId;
    const input = form.querySelector('[name="body"]');
    input.placeholder = parentId ? 'Write a reply...' : 'Write a comment...';
    article.querySelector('[data-open-comment]')?.setAttribute('aria-expanded', 'true');
    input.focus();
}

document.addEventListener('click', (event) => {
    const comment = event.target.closest('[data-open-comment]');
    if (comment) openCommentForm(comment.closest('article'));

    // Delegated so Reply buttons inside comments loaded later by "View all comments" also work.
    const reply = event.target.closest('[data-reply-comment]');
    if (reply) openCommentForm(reply.closest('article'), reply.dataset.replyComment);
});

// Edit on your own comment, for its first few minutes. Delegated, so it also works on
// comments added later (your new comment, "View all comments").
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-edit-comment]');
    if (!button) return;
    const line = button.closest('[data-comment]');
    if (Date.now() > Number(button.dataset.editUntil || 0)) {
        button.remove();
        alertDialog({ title: 'Too late to edit', message: 'Comments can only be edited in the first 15 minutes after posting.' });
        return;
    }
    const body = await promptDialog({
        title: 'Edit comment',
        label: 'Comment',
        value: line?.querySelector('[data-comment-body]')?.textContent || '',
        multiline: true,
        maxLength: 2000,
        confirmLabel: 'Save changes',
    });
    if (body === null) return;
    try {
        const data = await request(`/comments/${button.dataset.editComment}`, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ body }),
        });
        // Rendered and escaped by the same Blade partial as the rest of the comments.
        if (line) line.outerHTML = data.html;
        showToast(data.warning ? 'Comment saved. A moderator will review the wording.' : 'Comment saved.');
    } catch (error) {
        showToast(error.message, 'error');
    }
});

// Delete on your own comment (admins: on any). Delegated, like Edit.
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-delete-comment]');
    if (!button) return;
    const line = button.closest('[data-comment]');
    // A top-level comment sits alone in its box, with its replies; a reply is indented under it.
    const box = line?.parentElement;
    const isReply = box?.classList.contains('ml-9');
    const hasReplies = !isReply && box?.querySelectorAll('[data-comment]').length > 1;
    const ok = await confirmDialog({
        title: 'Delete this comment?',
        message: hasReplies ? 'It will be removed for everyone, along with its replies.' : 'It will be removed for everyone.',
        confirmLabel: 'Delete',
        danger: true,
    });
    if (!ok) return;
    try {
        const data = await request(`/comments/${button.dataset.deleteComment}`, { method: 'DELETE' });
        const article = button.closest('article');
        // A comment you just wrote has no reply box around it, so remove its own box.
        (isReply ? box : line?.closest('.rounded-xl') || line)?.remove();
        changeCommentCount(article, -(data.removed || 1));
        showToast('Comment deleted.');
    } catch (error) {
        showToast(error.message, 'error');
    }
});

// Photo picker on the post form: at most 4 photos, shown as thumbnails before posting.
const MAX_PHOTOS = 4;
document.querySelectorAll('[data-photo-input]').forEach((input) => {
    const form = input.closest('form');
    const preview = form.querySelector('[data-photo-preview]');
    const label = form.querySelector('[data-photo-label]');
    input.addEventListener('change', () => {
        if (input.files.length > MAX_PHOTOS) {
            alertDialog({ title: `Up to ${MAX_PHOTOS} photos`, message: `A post can have up to ${MAX_PHOTOS} photos, so the first ${MAX_PHOTOS} you chose were kept.` });
            const kept = new DataTransfer();
            [...input.files].slice(0, MAX_PHOTOS).forEach((file) => kept.items.add(file));
            input.files = kept.files;
        }
        preview.replaceChildren(...[...input.files].map((file) => {
            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = file.name;
            image.className = 'aspect-square w-full rounded-lg object-cover';
            return image;
        }));
        preview.classList.toggle('hidden', input.files.length === 0);
        preview.classList.toggle('grid', input.files.length > 0);
        label.textContent = input.files.length ? `${input.files.length} photo${input.files.length > 1 ? 's' : ''}` : 'Photo';
    });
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
        showToast(error.message, 'error');
    }
});

// The home page's post box starts as one line, so the feed is what you see first (on a phone
// the full box took a third of the screen). It opens when tapped or focused, and folds back
// when left empty. Without JavaScript it simply stays open.
document.querySelectorAll('[data-composer]').forEach((form) => {
    const textarea = form.querySelector('textarea');
    const photos = form.querySelector('[data-photo-input]');
    const isEmpty = () => !textarea.value.trim() && !(photos?.files.length);
    const collapse = () => {
        form.dataset.collapsed = '';
        textarea.rows = 1;
    };
    const expand = () => {
        if (!('collapsed' in form.dataset)) return;
        delete form.dataset.collapsed;
        textarea.rows = 3;
    };

    if (!('keepOpen' in form.dataset) && isEmpty()) collapse();
    form.addEventListener('focusin', expand);
    form.addEventListener('focusout', () => {
        // Wait for focus to land, so moving between the box's own controls keeps it open.
        setTimeout(() => {
            if (!form.contains(document.activeElement) && isEmpty()) collapse();
        }, 150);
    });
});

// Teachers' and admins' post box: who an announcement is for, shown once it's an announcement.
document.querySelectorAll('[data-announcement-toggle]').forEach((toggle) => {
    const audience = toggle.closest('form')?.querySelector('[data-audience]');
    if (!audience) return;
    const update = () => {
        audience.classList.toggle('hidden', !toggle.checked);
        if (!toggle.checked) audience.querySelectorAll('select').forEach((select) => { select.value = ''; });
    };
    toggle.addEventListener('change', update);
    update();
});

// Staff can pick a time for the post to go out: the button then says "Schedule".
document.querySelectorAll('[data-schedule-input]').forEach((input) => {
    const button = input.form?.querySelector('button[type="submit"]');
    if (!button) return;
    const label = button.textContent;
    const update = () => {
        button.textContent = input.value ? 'Schedule' : label;
    };
    input.addEventListener('input', update);
    update();
});
