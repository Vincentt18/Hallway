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
