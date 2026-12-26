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
