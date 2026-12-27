// Small page behaviours declared with data attributes instead of inline onclick/onsubmit
// handlers, which the Content-Security-Policy blocks.

// <form data-confirm="Delete this post?">: ask before submitting.
document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);

// Every form that really leaves the page: show a spinner on the button that sent it and stop
// a second tap from sending it twice. Checked after the other handlers have run, so forms
// that send in the background (their scripts call preventDefault) are left alone; the button
// is changed a moment later, because a disabled button's name and value aren't sent.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || 'noBusy' in form.dataset || form.target === '_blank') return;
    setTimeout(() => {
        if (event.defaultPrevented) return;
        const button = event.submitter || form.querySelector('button:not([type="button"]), input[type="submit"]');
        if (!button) return;
        button.classList.add('is-busy');
        button.setAttribute('aria-busy', 'true');
        button.disabled = true;
    }, 0);
});

// Coming back with the Back button can show the page as it was left: undo the spinners.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    document.querySelectorAll('.is-busy').forEach((button) => {
        button.classList.remove('is-busy');
        button.removeAttribute('aria-busy');
        button.disabled = false;
    });
});

// <a data-back href="/fallback">: go back to wherever the user came from on this site, or to
// the link's own address when they arrived from elsewhere (a shared link, a bookmark).
document.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[data-back]');
    if (!link || event.metaKey || event.ctrlKey || event.shiftKey) return;
    let fromHere = false;
    try {
        fromHere = document.referrer !== '' && new URL(document.referrer).origin === window.location.origin;
    } catch {
        fromHere = false;
    }
    if (fromHere && window.history.length > 1) {
        event.preventDefault();
        window.history.back();
    }
});

/** Show a spinner on a button while a background request runs: setBusy(button, true/false). */
export function setBusy(button, busy) {
    if (!button) return;
    button.classList.toggle('is-busy', busy);
    button.toggleAttribute('aria-busy', busy);
    button.disabled = busy;
}

// <select data-autosubmit>: submit the form as soon as the choice changes.
document.addEventListener('change', (event) => {
    if (event.target.matches?.('select[data-autosubmit]')) {
        event.target.form?.submit();
    }
});

document.addEventListener('click', (event) => {
    // The "+" (create post) button: on a page with a post form, jump to it and start
    // typing; elsewhere the link opens the feed's form (see #compose below).
    const compose = event.target.closest?.('[data-compose]');
    if (compose && focusPostForm()) {
        event.preventDefault();
    }

    // <button data-toggle-target="selector">: show or hide that element.
    const toggle = event.target.closest?.('[data-toggle-target]');
    if (toggle) {
        document.querySelector(toggle.dataset.toggleTarget)?.classList.toggle('hidden');
    }
});

function focusPostForm() {
    const form = document.querySelector('[data-post-form]');
    if (!form) return false;
    form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    form.querySelector('textarea')?.focus({ preventScroll: true });
    return true;
}

if (window.location.hash === '#compose') {
    window.addEventListener('load', focusPostForm);
}

// <input type="file" data-image-preview="name" data-max-kb="2048">: show the chosen picture in the
// element marked data-preview="name" before the form is saved. A placeholder that isn't an <img>
// (such as initials) is swapped for one, using its data-preview-class for the picture's classes.
document.addEventListener('change', (event) => {
    const input = event.target;
    if (!input.matches?.('input[type="file"][data-image-preview]')) return;
    const file = input.files?.[0];
    if (!file) return;

    const maxKb = Number(input.dataset.maxKb || 0);
    if (maxKb && file.size > maxKb * 1024) {
        window.alert(`That picture is too big. Please choose one under ${Math.round(maxKb / 1024)} MB.`);
        input.value = '';
        return;
    }

    let preview = document.querySelector(`[data-preview="${input.dataset.imagePreview}"]`);
    if (!preview) return;
    if (preview.tagName !== 'IMG') {
        const image = document.createElement('img');
        image.className = preview.dataset.previewClass || preview.className;
        image.alt = '';
        image.dataset.preview = preview.dataset.preview;
        preview.replaceWith(image);
        preview = image;
    }
    if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
    preview.src = URL.createObjectURL(file);
    preview.classList.remove('hidden');
});
